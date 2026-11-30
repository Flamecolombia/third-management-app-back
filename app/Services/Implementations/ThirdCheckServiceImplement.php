<?php
    namespace App\Services\Implementations;

    use App\Exceptions\CustomException;
    use App\Models\FormThirdCheck;
    use App\Models\SupportThirdCheck;
    use App\Services\Interfaces\ThirdCheckServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\ThirdCheck;
    use App\Validator\ThirdCheckValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Log;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    class ThirdCheckServiceImplement implements ThirdCheckServiceInterface {

        use Commons;

        private $thirdCheck;
        private $validator;

        function __construct(ThirdCheckValidator $validator){
            $this->thirdCheck = new ThirdCheck;
            $this->validator = $validator;
        }    

        function list(string $thirdCheck, int $displayAll, int $getSpecific, int $getSupports, int $getForms){
            try {
                $thirdChecks = explode(',', urldecode($thirdCheck));
                $sql = $this->thirdCheck->from('third_checks as tc')
                ->select(
                    'tc.id',
                    'tc.name',
                    'tc.version',
                    'tc.required',
                    'tc.active'
                )

                ->when($getSpecific === 1, function ($query) use ($thirdChecks) {
                    return $query->whereIn('tc.id', $thirdChecks);
                })
                ->when($displayAll !== 1  , function ($query) use ($thirdChecks) {
                    return $query->where(function ($query) use ($thirdChecks) {
                        $query->where('tc.active', 1)
                            ->orWhereIn('tc.id', $thirdChecks);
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
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay registros para mostrar',
                                'detail' => 'Aún no se ha registrado ningún checkeo de tercero'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los checkeos de tercero',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $thirdCheck){
            try {
                $validation = $this->validate($this->validator, $thirdCheck, null, 'registrar', 'checheo de tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $query = $this->thirdCheck::create([
                    'name' => $thirdCheck['name'],
                    'version' => $thirdCheck['version'],
                    'caption' => $thirdCheck['caption'],
                    'required' => $thirdCheck['required'],
                    'active' => $thirdCheck['active'],
                    'created_at' => NOW(),
                ]);
                $thirdCheckId = $query->id;
                if(isset($thirdCheck['supports']) && is_array($thirdCheck['supports']) && count($thirdCheck['supports']) > 0) {
                    $supports = collect(array_unique($thirdCheck['supports']))->map(fn($value) => [
                        'third_check' => $thirdCheckId,
                        'support' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    SupportThirdCheck::insert($supports);
                }
                if(isset($thirdCheck['forms']) && is_array($thirdCheck['forms']) && count($thirdCheck['forms']) > 0) {
                    $forms = collect(array_unique($thirdCheck['forms']))->map(fn($value) => [
                        'third_check' => $thirdCheckId,
                        'form' => $value,
                        'created_at' => NOW(),
                    ])->toArray();
                    FormThirdCheck::insert($forms);
                }
                $file = isset($thirdCheck['document']) ? $thirdCheck['document'] : null;
                if (is_file($file)) {
                    $extension = $file->getClientOriginalExtension();
                    $filePath = 'THIRD_CHECKS_DOCUMENTS/'.md5(Str::uuid()).'.'.$extension;
                    Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->putFileAs($file, $filePath);
                    if(!Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->exists($filePath)) {
                        throw new CustomException(
                            'No se ha podido registrar el checkeo de tercero',
                            0,
                            'Falló la carga del documento en el repositorio'
                        );
                    }
                    $query->document = $filePath;
                    $query->update();
                }
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Checkeo de tercero registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                DB::rollBack();
                if ($e instanceof CustomException) {
                    $textMessage = $e->getMessage();
                    $textDetail = $e->getDetail();
                } else {
                    $textMessage = 'Advertencia al registrar el checkeo de tercero';
                    $textDetail = 'Si este problema persiste, contacte con un administrador'.$e->getMessage();
                }
                return response()->json([
                    'message' => [
                        [
                            'text' => $textMessage,
                            'detail' => $textDetail
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $thirdCheck, int $id){
            try {
                $validation = $this->validate($this->validator, $thirdCheck, $id, 'actualizar', 'checkeo de tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->thirdCheck::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    $sql->name = $thirdCheck['name'];
                    $sql->version = $thirdCheck['version'];
                    $sql->caption = $thirdCheck['caption'];
                    $sql->required = $thirdCheck['required'];
                    $sql->active = $thirdCheck['active'];
                    SupportThirdCheck::where('third_check', $id)->delete();
                    if(isset($thirdCheck['supports']) && is_array($thirdCheck['supports']) && count($thirdCheck['supports']) > 0) {
                        $supports = collect(array_unique($thirdCheck['supports']))->map(fn($value) => [
                            'third_check' => $id,
                            'support' => $value,
                            'created_at' => NOW(),
                        ])->toArray();
                        SupportThirdCheck::insert($supports);
                    }
                    FormThirdCheck::where('third_check', $id)->delete();
                    if(isset($thirdCheck['forms']) && is_array($thirdCheck['forms']) && count($thirdCheck['forms']) > 0) {
                        $forms = collect(array_unique($thirdCheck['forms']))->map(fn($value) => [
                            'third_check' => $id,
                            'form' => $value,
                            'created_at' => NOW(),
                        ])->toArray();
                        FormThirdCheck::insert($forms);
                    }
                    $file = isset($thirdCheck['document']) ? $thirdCheck['document'] : null;
                    if (
                        !empty($sql->document) 
                        && (
                            is_file($file)
                            || (
                                is_null($file)
                                && $thirdCheck['removedDocument'] === '1'
                            )
                        )
                    ) {
                        Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->delete($sql->document);
                        $sql->document = '';
                    }
                    if (is_file($file)) {
                        $extension = $file->getClientOriginalExtension();
                        $filePath = 'THIRD_CHECKS_DOCUMENTS/'.md5(Str::uuid()).'.'.$extension;
                        Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->putFileAs($file, $filePath);
                        if(!Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->exists($filePath)) {
                            throw new CustomException(
                                'No se ha podido registrar el checkeo de tercero',
                                0,
                                'Falló la carga del documento en el repositorio'
                            );
                        }
                        $sql->document = $filePath;
                    }
                    $sql->save();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Checkeo de tercero actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el registro',
                                'detail' => 'El checkeo de tercero no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el checkeo de tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->thirdCheck::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    SupportThirdCheck::where('third_check', $id)->delete();
                    FormThirdCheck::where('third_check', $id)->delete();
                    Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->delete($sql->document);
                    $sql->delete();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Checkeo de tercero eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el registro',
                                'detail' => 'El checkeo de tercero no existe'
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
                                'text' => 'Advertencia al eliminar el checkeo de tercero',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el registro',
                                'detail' => 'El checkeo de tercero se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->thirdCheck::select(
                    'id',
                    'name',
                    'version',
                    'caption',
                    'document',
                    'required',
                    'active',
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
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El checkeo de tercero no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al consultar el checkeo de tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function getDocument(int $id){
            try {
                $document = $this->thirdCheck::where('id', $id)->value('document');
                Log::info($document);
                if(!empty(trim($document))) {
                    if (!Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->exists($document)) {
                        throw new CustomException(
                            'No se ha podido obtener el documento',
                            0,
                            'El documento no existe en el repositorio'
                        );
                    } else {
                        Log::info('entroaqui');
                        return Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->response($document);
                    }
                } else {
                    throw new CustomException(
                        'No se ha podido obtener el documento',
                        0,
                        'El registro no tiene un documento asociado'
                    );
                }
            } catch (\Throwable $e) {
                if ($e instanceof CustomException) {
                    $textMessage = $e->getMessage();
                    $textDetail = $e->getDetail();
                } else {
                    $textMessage = 'Se ha presentado un inconveniente al obtener el documento';
                    $textDetail = 'Si este problema persiste, contacte con un administrador';
                }
                return response()->json([
                    'message' => [
                        [
                            'text' => $textMessage,
                            'detail' => $textDetail
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>