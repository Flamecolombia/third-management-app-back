<?php
namespace App\Services\Implementations;

use App\Services\Interfaces\AuditorServiceInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Validator\AuditorValidator;
use App\Traits\Commons;
use Illuminate\Support\Facades\DB;
use App\Models\{
    Auditor,
    FormAuditor,
    SupportAuditor,
    ThirdCheckAuditor,
    User
};
use Spatie\Permission\Models\Role as SPRole;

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
                // Chequeos siempre se devuelven para calcular el alcance informativo en el front.
                $sql->each(function ($item) {
                    $item->thirdChecks = $item->thirdChecks()
                    ->pluck('third_checks.id')
                    ->toArray();
                });
                return response()->json([
                    'data' => $sql,
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'No hay auditores para mostrar',
                            'detail' => 'Aún no se ha registrado ningun auditor',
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
            $this->syncAuditorScope($auditorId, $auditor);
            $this->assignAuditorRole((int) $auditor['user']);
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
                $this->syncAuditorScope($id, $auditor);
                $this->assignAuditorRole((int) $auditor['user']);
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Auditor actualizado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el auditor',
                            'detail' => 'El auditor no existe'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => [
                    [
                        'text' => 'Advertencia al actualizar el auditor',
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
                ThirdCheckAuditor::where('auditor', $id)->delete();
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
                $sql->thirdChecks = $sql->thirdChecks()
                    ->pluck('third_checks.id')
                    ->toArray();
                return response()->json([
                    'data' => $sql
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'El auditor no existe',
                            'detail' => 'por favor recargue la página'
                        ]
                    ]
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'message' => [
                    [
                        'text' => 'Se ha presentado un error al buscar el auditor',
                        'detail' => 'Si este problema persiste, contacte con un administrador'
                    ]
                ]
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function syncAuditorScope(int $auditorId, array $auditor): void
    {
        SupportAuditor::where('auditor', $auditorId)->delete();
        $supports = $auditor['supports'] ?? [];
        if (count($supports) > 0) {
            SupportAuditor::insert(collect(array_unique($supports))->map(fn($value) => [
                'auditor' => $auditorId,
                'support' => $value,
                'created_at' => NOW(),
            ])->toArray());
        }
        FormAuditor::where('auditor', $auditorId)->delete();
        $forms = $auditor['forms'] ?? [];
        if (count($forms) > 0) {
            FormAuditor::insert(collect(array_unique($forms))->map(fn($value) => [
                'auditor' => $auditorId,
                'form' => $value,
                'created_at' => NOW(),
            ])->toArray());
        }
        ThirdCheckAuditor::where('auditor', $auditorId)->delete();
        $thirdChecks = $auditor['thirdChecks'] ?? [];
        if (count($thirdChecks) > 0) {
            ThirdCheckAuditor::insert(collect(array_unique($thirdChecks))->map(fn($value) => [
                'auditor' => $auditorId,
                'third_check' => $value,
                'created_at' => NOW(),
            ])->toArray());
        }
    }

    private function assignAuditorRole(int $userId): void
    {
        $role = SPRole::where('name', 'Auditor')->where('guard_name', 'api')->first();
        $user = User::find($userId);
        if ($role && $user && !$user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}
?>