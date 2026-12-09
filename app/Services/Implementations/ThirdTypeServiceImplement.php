<?php
    namespace App\Services\Implementations;


    use App\Services\Interfaces\ThirdTypeServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Validator\ThirdTypeValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    use App\Models\{
    AuditGroupThirdType,
    FormThirdType,
        ThirdType,
        SupportThirdType,
        ThirdCheckThirdType,
        ThirdTypeTnsThirdTypeColumn
    };


    class ThirdTypeServiceImplement implements ThirdTypeServiceInterface {

        use Commons;

        private $thirdType;
        private $validator;

        function __construct(ThirdTypeValidator $validator){
            $this->thirdType = new ThirdType;
            $this->validator = $validator;
        }

        function list(
            string $thirdType,
            int $displayAll,
            int $getSpecific,
            int $getSupports,
            int $getForms,
            int $getThirdCheks,
            int $getAuditGroups,
        ){
            try {
                $thirdTypes = explode(',', urldecode($thirdType));
                $sql = $this->thirdType->from('third_types as tt')
                ->select(
                    'tt.id',
                    'tt.name',
                    'tt.active'
                )
                ->when($getSpecific === 1, function ($query) use ($thirdTypes) {
                    return $query->whereIn('tt.id', $thirdTypes);
                })
                ->when($displayAll !== 1  , function ($query) use ($thirdTypes) {
                    return $query->where(function ($query) use ($thirdTypes) {
                        $query->where('tt.active', 1)
                            ->orWhereIn('tt.id', $thirdTypes);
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
                    if($getAuditGroups === 1) {
                        $sql->each(function ($item) {
                            $item->auditGroups = $item->auditGroups()
                            ->pluck('third_checks.id')
                            ->toArray();
                        });
                    }
                    if($getThirdCheks === 1) {
                        $sql->each(function ($item) {
                            $item->thirdChecks = $item->thirdChecks()
                            ->pluck('third_checks.id')
                            ->toArray();
                        });
                    }
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay tipos de tercero para mostrar',
                                'detail' => 'Aún no se ha registrado ningun tipo de tercero'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los tipos de tercero',
                            'detail' => 'intente recargando la página'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }


        function create(array $thirdType){
            try {
                $validation = $this->validate($this->validator, $thirdType, null, 'registrar', 'tipo de tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $query = $this->thirdType::create([
                    'name' => $thirdType['name'],
                    'active' => $thirdType['active']
                ]);
                $thirdTypeId = $query->id;
                $supports = collect(array_unique($thirdType['supports']))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'support' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                SupportThirdType::insert($supports);
                $forms = collect(array_unique($thirdType['forms']))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'form' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                FormThirdType::insert($forms);
                $auditGroups = collect(array_unique($thirdType['auditGroups']))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'audit_group' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                AuditGroupThirdType::insert($auditGroups);
                $thirdChecks = collect(array_unique($thirdType['thirdChecks']))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'third_check' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                ThirdCheckThirdType::insert($thirdChecks);
                $tnsThirdTypeColumns = collect(array_unique($thirdType['tnsThirdTypeColumns']))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'tns_third_type_column' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                ThirdTypeTnsThirdTypeColumn::insert($tnsThirdTypeColumns);
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Tipo de tercero registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el tipo de tercero'.$e->getMessage(),
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $thirdType, int $id){
            try {
                $validation = $this->validate($this->validator, $thirdType, $id, 'actualizar', 'tipo de tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->thirdType::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    $sql->name = $thirdType['name'];
                    $sql->active = $thirdType['active'];
                    $sql->save();
                    SupportThirdType::where('third_type', $id)->delete();
                    $supports = collect(array_unique($thirdType['supports']))->map(fn($value) => [
                        'third_type' => $id,
                        'support' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    SupportThirdType::insert($supports);
                    FormThirdType::where('third_type', $id)->delete();
                    $forms = collect(array_unique($thirdType['forms']))->map(fn($value) => [
                        'third_type' => $id,
                        'form' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    FormThirdType::insert($forms);
                    AuditGroupThirdType::where('third_type', $id)->delete();
                    $auditGroups = collect(array_unique($thirdType['auditGroups']))->map(fn($value) => [
                        'third_type' => $id,
                        'audit_group' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    AuditGroupThirdType::insert($auditGroups);
                    ThirdCheckThirdType::where('third_type', $id)->delete();
                    $thirdChecks = collect(array_unique($thirdType['thirdChecks']))->map(fn($value) => [
                        'third_type' => $id,
                        'third_check' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    ThirdCheckThirdType::insert($thirdChecks);
                    ThirdTypeTnsThirdTypeColumn::where('third_type', $id)->delete();
                    $tnsThirdTypeColumns = collect(array_unique($thirdType['tnsThirdTypeColumns']))->map(fn($value) => [
                        'third_type' => $id,
                        'tns_third_type_column' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    ThirdTypeTnsThirdTypeColumn::insert($tnsThirdTypeColumns);
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tipo de tercero actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el tipo de tercero',
                                'detail' => 'El tipo de tercero no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el tipo de tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->thirdType::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    SupportThirdType::where('third_type', $id)->delete();
                    ThirdTypeTnsThirdTypeColumn::where('third_type', $id)->delete();
                    FormThirdType::where('third_type', $id)->delete();
                    AuditGroupThirdType::where('third_type', $id)->delete();
                    ThirdCheckThirdType::where('third_type', $id)->delete();
                    $sql->delete();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tipo de tercero eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el tipo de tercero',
                                'detail' => 'El tipo de tercero no existe'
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
                                'text' => 'Advertencia al eliminar el tipo de tercero',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el tipo de tercero',
                                'detail' => 'El tipo de tercero se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->thirdType::select(
                    'id',
                    'name',
                    'active'
                )
                ->where('id', $id)   
                ->first();
                if(!empty($sql)) {
                    $sql->supports = $sql->supports()
                        ->pluck('supports.id')
                        ->toArray();
                    $sql->forms = $sql->forms()
                        ->pluck('forms.id')
                        ->toArray();
                    $sql->auditGroups = $sql->auditGroups()
                        ->pluck('forms.id')
                        ->toArray();
                    $sql->thirdChecks = $sql->thirdChecks()
                        ->pluck('third_checks.id')
                        ->toArray();
                    $sql->tnsThirdTypeColumns = $sql->tnsThirdTypeColumns()
                        ->pluck('tns_third_type_columns.id')
                        ->toArray();
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El tipo de tercero no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el tipo de tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>