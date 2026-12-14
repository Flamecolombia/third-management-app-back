<?php
namespace App\Services\Implementations;

use App\Services\Interfaces\AuditorServiceInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Validator\AuditorValidator;
use App\Traits\Commons;
use Illuminate\Support\Facades\DB;
use App\Models\{
    AuditGroupUser,
    Auditor,
    SupportAuditGroup,
    FormAuditGroup,
    FormAuditor,
    SupportAuditor
};

class AuditorServiceImplement implements AuditorServiceInterface {

    use Commons;

    private $auditor;
    private $validator;

    function __construct(AuditorValidator $validator){
        $this->auditor = new Auditor();
        $this->validator = $validator;
    }

    function list(string $auditor, int $displayAll, int $getSpecific, int $getForms, int $getSupports){
        try {
            $auditors = explode(',', urldecode($auditor));
            $sql = $this->auditor->from('auditors as a')
            ->select(
                'a.id',
                'u.name as user',
                'a.active'
            )
            ->join('users as u', 'a.user', 'u.id')
            ->when($getSpecific === 1, function ($query) use ($auditors) {
                return $query->whereIn('a.id', $auditors);
            })
            ->when($displayAll !== 1  , function ($query) use ($auditors) {
                return $query->where(function ($query) use ($auditors) {
                    $query->where('a.active', 1)
                    ->orWhereIn('a.id', $auditors);
                });
            })
            ->get();
            if (count($sql) > 0){
                if($getSupports === 1) {
                    $sql->each(function ($item) {
                        $item->supports = $item->supports()
                        ->pluck('supports.id')
                        ->toArray();
                    });
                }
                if($getForms === 1) {
                    $sql->each(function ($item) {
                        $item->forms = $item->forms()
                        ->pluck('forms.id')
                        ->toArray();
                    });
                }
                return response()->json([
                    'data' => $sql,
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No hay auditores para mostrar',
                            'detail' => 'Aún no se ha registrado ningun grupo de auditoría',
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al cargar los auditores',
                        'detail' => 'intente recargando la página',
                        'error' => $e->getMessage(),
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    function create(array $auditor){
        try {
            $validation = $this->validate($this->validator, $auditor, null, 'registrar', 'auditor', null);
            if ($validation['success'] === false) {
                return response()->json([
                    'message' => $validation['message']
                ], Response::HTTP_BAD_REQUEST);
            }
            DB::beginTransaction();
            $query = $this->auditor::create([
                'user' => $auditor['user'],
                'observation' => $auditor['observation'] ?? '',
                'active' => $auditor['active']
            ]);  
            $auditorId = $query->id;
            if(count($auditor['supports']) > 0) {
                $supports = collect(array_unique($auditor['supports']))->map(fn($value) => [
                    'auditor' => $auditorId,
                    'support' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                SupportAuditor::insert($supports);
            }
            if(count($auditor['forms']) > 0) {
                $supports = collect(array_unique($auditor['forms']))->map(fn($value) => [
                    'auditor' => $auditorId,
                    'form' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                FormAuditor::insert($supports);
            }
            DB::commit();
            return response()->json([
                'message' => [
                    [
                        'text' => 'Auditor registrado con éxito',
                        'detail' => null
                    ]
                ]
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => [
                    [
                        'text' => 'Advertencia al registrar el auditor',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function update(array $auditor, int $id){
        try {
            $validation = $this->validate($this->validator, $auditor, $id, 'actualizar', 'auditor', null);
            if ($validation['success'] === false) {
                return response()->json([
                    'message' => $validation['message']
                ], Response::HTTP_BAD_REQUEST);
            }
            $sql = $this->auditor::find($id);
            if(!empty($sql)) {
                DB::beginTransaction();
                $sql->user = $auditor['user'];
                $sql->observation = $auditor['observation'] ?? '';
                $sql->active = $auditor['active'];
                $sql->save();
                SupportAuditor::where('auditor', $id)->delete();
                if(count($auditor['supports']) > 0) {
                    $supports = collect(array_unique($auditor['supports']))->map(fn($value) => [
                        'auditor' => $id,
                        'support' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    SupportAuditor::insert($supports);
                }
                FormAuditor::where('auditor', $id)->delete();
                if(count($auditor['forms']) > 0) {
                    $supports = collect(array_unique($auditor['forms']))->map(fn($value) => [
                        'auditor' => $id,
                        'form' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    FormAuditor::insert($supports);
                }
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Grupo de auditoría actualizado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el grupo de auditoría',
                            'detail' => 'El grupo de auditoría no existe'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => [
                    [
                        'text' => 'Advertencia al actualizar el grupo de auditoría',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function delete(int $id){   
        try {
            $sql = $this->auditor::find($id);
            if(!empty($sql)) {
                DB::beginTransaction();
                SupportAuditor::where('auditor', $id)->delete();
                FormAuditor::where('auditor', $id)->delete();
                $sql->delete();
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Auditor eliminado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al eliminar el auditor',
                            'detail' => 'El auditor no existe'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($e->getCode() !== "23000") {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al eliminar el auditor',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No se permite eliminar el auditor',
                            'detail' => 'El auditor se encuentra asociado a otro registro'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }

    function get(int $id){
        try {
            $sql = $this->auditor::select(
                'id',
                'user',
                'observation',
                'active'
            )
            ->where('id', $id)   
            ->first();
            if(!empty($sql)) {
                $sql->forms = $sql->forms()
                    ->pluck('forms.id')
                    ->toArray();
                $sql->supports = $sql->supports()
                    ->pluck('supports.id')
                    ->toArray();
                return response()->json([
                    'data' => $sql
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'El grupo de auditoría no existe',
                            'detail' => 'por favor recargue la página'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al buscar el grupo de auditoría',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
?>