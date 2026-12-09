<?php
    namespace App\Services\Implementations;

    use App\Services\Interfaces\AuditGroupServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Validator\AuditGroupValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    use App\Models\{
        AuditGroup,
        AuditGroupUser,
        SupportAuditGroup,
        FormAuditGroup
    };

    class AuditGroupServiceImplement implements AuditGroupServiceInterface {

        use Commons;

        private $auditGroup;
        private $validator;

        function __construct(AuditGroupValidator $validator){
            $this->auditGroup = new AuditGroup;
            $this->validator = $validator;
        }

        function list(string $auditGroup, int $displayAll, int $getSpecific){
            try {
                $auditGroups = explode(',', urldecode($auditGroup));
                $sql = $this->auditGroup->from('audit_groups as ag')
                ->select(
                    'ag.id',
                    'ag.name',
                    DB::Raw('IF(ag.criterion = "AL", CONCAT("AL MENOS ", ag.at_least, " APROBACIONES"), "TODAS LAS APROBACIONES") as criterion'),
                    'ag.active'
                )
                ->when($getSpecific === 1, function ($query) use ($auditGroups) {
                    return $query->whereIn('ag.id', $auditGroups);
                })
                ->when($displayAll !== 1  , function ($query) use ($auditGroups) {
                    return $query->where(function ($query) use ($auditGroups) {
                        $query->where('ag.active', 1)
                        ->orWhereIn('ag.id', $auditGroups);
                    });
                })
                ->get();

                if (count($sql) > 0){
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay grupos de auditoría para mostrar',
                                'detail' => 'Aún no se ha registrado ningun grupo de auditoría'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los grupos de auditoría',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }


        function create(array $auditGroup){
            try {
                $validation = $this->validate($this->validator, $auditGroup, null, 'registrar', 'grupo de auditoría', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $query = $this->auditGroup::create([
                    'name' => $auditGroup['name'],
                    'criterion' => $auditGroup['criterion'],
                    'at_least' => $auditGroup['atLeast'],
                    'observation' => $auditGroup['observation'] ?? '',
                    'active' => $auditGroup['active']
                ]);  
                $auditGroupId = $query->id;
                $users = collect(array_unique($auditGroup['users']))->map(fn($value) => [
                    'audit_group' => $auditGroupId,
                    'user' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                AuditGroupUser::insert($users);
                /* $supports = collect(array_unique($auditGroup['supports']))->map(fn($value) => [
                    'audit_group' => $auditGroupId,
                    'support' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                SupportAuditGroup::insert($supports);
                $forms = collect(array_unique($auditGroup['forms']))->map(fn($value) => [
                    'audit_group' => $auditGroupId,
                    'form' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                FormAuditGroup::insert($forms); */
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Grupo de auditoria registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el grupo de auditoría',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $auditGroup, int $id){
            try {
                $validation = $this->validate($this->validator, $auditGroup, $id, 'actualizar', 'grupo de auditoría', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->auditGroup::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    $sql->name = $auditGroup['name'];
                    $sql->criterion = $auditGroup['criterion'];
                    $sql->at_least = $auditGroup['atLeast'];
                    $sql->observation = $auditGroup['observation'] ?? '';
                    $sql->active = $auditGroup['active'];
                    $sql->save();
                    AuditGroupUser::where('audit_group', $id)->delete();
                    $users = collect(array_unique($auditGroup['users']))->map(fn($value) => [
                        'audit_group' => $id,
                        'user' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    AuditGroupUser::insert($users);
                    /* SupportAuditGroup::where('audit_group', $id)->delete();
                    $supports = collect(array_unique($auditGroup['supports']))->map(fn($value) => [
                        'audit_group' => $id,
                        'support' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    SupportAuditGroup::insert($supports);
                    FormAuditGroup::where('audit_group', $id)->delete();
                    $forms = collect(array_unique($auditGroup['forms']))->map(fn($value) => [
                        'audit_group' => $id,
                        'form' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    FormAuditGroup::insert($forms); */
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
                $sql = $this->auditGroup::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    AuditGroupUser::where('audit_group', $id)->delete();
                    FormAuditGroup::where('audit_group', $id)->delete();
                    SupportAuditGroup::where('audit_group', $id)->delete();
                    $sql->delete();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Grupo de auditoría eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el grupo de auditoría',
                                'detail' => 'El grupo de auditoría no existe'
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
                                'text' => 'Advertencia al eliminar el grupo de auditoría',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el grupo de auditoría',
                                'detail' => 'El grupo de auditoría se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->auditGroup::select(
                    'id',
                    'name',
                    'criterion',
                    'at_least as atLeast',
                    'observation',
                    'active'
                )
                ->where('id', $id)   
                ->first();
                if(!empty($sql)) {
                    $sql->users = $sql->users()
                        ->pluck('users.id')
                        ->toArray();
                    /* $sql->forms = $sql->forms()
                        ->pluck('forms.id')
                        ->toArray();
                    $sql->supports = $sql->supports()
                        ->pluck('supports.id')
                        ->toArray(); */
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