<?php
namespace App\Services\Implementations;


use App\Services\Interfaces\ThirdTypeServiceInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Validator\ThirdTypeValidator;
use App\Traits\Commons;
use Illuminate\Support\Facades\DB;
use App\Models\{
    AuditorThirdType,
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
        int $getThirdCheks,
        int $getAuditors,
        int $getForms,
        int $getSupports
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
                if($getAuditors === 1) {
                    $sql->each(function ($item) {
                        $item->auditors = $item->auditors()
                        ->pluck('auditors.id')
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
                if($getForms === 1) {
                    $sql->each(function ($item) {
                        $item->forms = $item->forms()
                        ->pluck('forms.id')
                        ->toArray();
                    });
                }
                if($getSupports === 1) {
                    $sql->each(function ($item) {
                        $item->supports = $item->supports()
                        ->pluck('supports.id')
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
            if(count($thirdType['auditors']) > 0) {
                $auditors = collect(array_unique($thirdType['auditors']))->map(fn($value) => [
                    'third_type' => $thirdTypeId ,
                    'auditor' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                AuditorThirdType::insert($auditors);
            }
            ThirdCheckThirdType::where('third_type', $thirdTypeId )->delete();
            if(count($thirdType['thirdChecks']) > 0) {
                $thirdChecks = collect(array_unique($thirdType['thirdChecks']))->map(fn($value) => [
                    'third_type' => $thirdTypeId ,
                    'third_check' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                ThirdCheckThirdType::insert($thirdChecks);
            }
            $forms = $thirdType['forms'] ?? [];
            if(count($forms) > 0) {
                $formsInsert = collect(array_unique($forms))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'form' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                FormThirdType::insert($formsInsert);
            }
            $supports = $thirdType['supports'] ?? [];
            if(count($supports) > 0) {
                $supportsInsert = collect(array_unique($supports))->map(fn($value) => [
                    'third_type' => $thirdTypeId,
                    'support' => $value,
                    'created_at' => NOW(),
                ])->toArray();
                SupportThirdType::insert($supportsInsert);
            }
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
                AuditorThirdType::where('third_type', $id)->delete();
                if(count($thirdType['auditors']) > 0) {
                    $auditors = collect(array_unique($thirdType['auditors']))->map(fn($value) => [
                        'third_type' => $id,
                        'auditor' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    AuditorThirdType::insert($auditors);
                }
                ThirdCheckThirdType::where('third_type', $id)->delete();
                if(count($thirdType['thirdChecks']) > 0) {
                    $thirdChecks = collect(array_unique($thirdType['thirdChecks']))->map(fn($value) => [
                        'third_type' => $id,
                        'third_check' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    ThirdCheckThirdType::insert($thirdChecks);
                }
                FormThirdType::where('third_type', $id)->delete();
                $forms = $thirdType['forms'] ?? [];
                if(count($forms) > 0) {
                    $formsInsert = collect(array_unique($forms))->map(fn($value) => [
                        'third_type' => $id,
                        'form' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    FormThirdType::insert($formsInsert);
                }
                SupportThirdType::where('third_type', $id)->delete();
                $supports = $thirdType['supports'] ?? [];
                if(count($supports) > 0) {
                    $supportsInsert = collect(array_unique($supports))->map(fn($value) => [
                        'third_type' => $id,
                        'support' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    SupportThirdType::insert($supportsInsert);
                }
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
                ThirdTypeTnsThirdTypeColumn::where('third_type', $id)->delete();
                AuditorThirdType::where('third_type', $id)->delete();
                ThirdCheckThirdType::where('third_type', $id)->delete();
                FormThirdType::where('third_type', $id)->delete();
                SupportThirdType::where('third_type', $id)->delete();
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
                $sql->auditors = $sql->auditors()
                    ->pluck('auditors.id')
                    ->toArray();
                $sql->thirdChecks = $sql->thirdChecks()
                    ->pluck('third_checks.id')
                    ->toArray();
                $sql->forms = $sql->forms()
                    ->pluck('forms.id')
                    ->toArray();
                $sql->supports = $sql->supports()
                    ->pluck('supports.id')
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