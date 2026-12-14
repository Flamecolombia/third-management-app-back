<?php
    namespace App\Services\Implementations;

    use App\Exceptions\CustomException;
    use App\Services\Interfaces\SupportServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\Support;
    use App\Validator\SupportValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Log;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    class SupportServiceImplement implements SupportServiceInterface {

        use Commons;

        private $support;
        private $validator;

        function __construct(SupportValidator $validator){
            $this->support = new Support;
            $this->validator = $validator;
        }    

        function list(string $support, int $displayAll, int $getSpecific){
            try {
                $supports = explode(',', urldecode($support));
                $sql = $this->support->from('supports as s')
                ->select(
                    's.id',
                    's.code',
                    's.name',
                    's.has_issue_date as hasIssueDate',
                    's.has_expiration_date as hasExpirationDate',
                    'template',
                    's.active'
                )
                ->when($getSpecific === 1, function ($query) use ($supports) {
                    return $query->whereIn('s.id', $supports);
                })
                ->when($displayAll !== 1  , function ($query) use ($supports) {
                    return $query->where(function ($query) use ($supports) {
                        $query->where('s.active', 1)
                            ->orWhereIn('s.id', $supports);
                    });
                })
                ->orderBy('s.name')
                ->get();

                $parameters = $this->getParameterValue(['SupportExtensions']);

                if(empty($parameters['SupportExtensions'])) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se pueden cargar los soportes',
                                'detail' => 'No se encontro una parametrización para extensión de soportes'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }

                $extensions = $parameters['SupportExtensions'];

                if (count($sql) > 0){
                    return response()->json([
                        'data' => $sql,
                        'extensions' => $extensions
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay soportes para mostrar',
                                'detail' => 'Aún no se ha registrado ningun soporte'
                            ]
                        ],
                        'extensions' => $extensions
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los soportes',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $support){
            try {
                $validation = $this->validate($this->validator, $support, null, 'registrar', 'soporte', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $supportQuery = $this->support::create([
                    'code' => $support['code'],
                    'name' => $support['name'],
                    'allowed_extensions' => $support['allowedExtensions'],
                    'max_size' => $support['maxSize'],
                    'observation' => $support['observation'],
                    'has_issue_date' => $support['hasIssueDate'],
                    'has_expiration_date' => $support['hasExpirationDate'],
                    'active' => $support['active'],
                    'created_at' => NOW(),
                ]);
                $file = isset($support['template']) ? $support['template'] : null;
                if (is_file($file)) {
                    $extension = $file->getClientOriginalExtension();
                    $filePath = 'support_templates/'.md5(Str::uuid()).'.'.$extension;
                    Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->putFileAs($file, $filePath);
                    if(!Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->exists($filePath)) {
                        throw new CustomException(
                            'No se ha podido cargar el archivo',
                            0,
                            'Algo falló en el repositorio'
                        );
                    }
                    $supportQuery->template = $filePath;
                    $supportQuery->update();
                }
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Soporte registrado con éxito',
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
                    $textMessage = 'Advertencia al registrar el soporte';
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

        function update(array $support, int $id){
            try {
                $validation = $this->validate($this->validator, $support, $id, 'actualizar', 'soporte', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->support::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    $sql->name = $support['name'];
                    $sql->code = $support['code'];
                    $sql->allowed_extensions = $support['allowedExtensions'];
                    $sql->max_size = $support['maxSize'];
                    $sql->active = $support['active'];
                    $sql->has_issue_date = $support['hasIssueDate'];
                    $sql->has_expiration_date = $support['hasExpirationDate'];
                    $sql->observation = $support['observation'];
                    $sql->created_at = NOW();
                    $file = isset($support['template']) ? $support['template'] : null;
                    $lastTemplate = $sql->template;
                    if (is_file($file)) {
                        $extension = $file->getClientOriginalExtension();
                        $filePath = 'support_templates/'.md5(Str::uuid()).'.'.$extension;
                        Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->putFileAs($file, $filePath);
                        $sql->template = $filePath;
                    }
                    if(!is_file($file) && is_null($support['templateUrl']) && $lastTemplate !== '') {
                        $sql->template = '';
                    }
                    if((is_file($file) && $lastTemplate !== '') || (is_null($support['templateUrl']) && $lastTemplate !== '')) {
                        Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->delete($lastTemplate);
                    }
                    $sql->save();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Soporte actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el soporte',
                                'detail' => 'El soporte no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el soporte',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->support::find($id);
                if(!empty($sql)) {
                    $template = $sql->template;
                    $sql->delete();
                    if (!empty($template)) {
                        Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->delete($template);
                    }
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Soporte eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el soporte',
                                'detail' => 'El soporte no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el soporte',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el registro',
                                'detail' => 'El soporte se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->support::select(
                    'id',
                    'code',
                    'name',
                    'allowed_extensions as allowedExtensions',
                    'max_size as maxSize',
                    'template as templateUrl',
                    'observation',
                    'has_issue_date as hasIssueDate',
                    'has_expiration_date as hasExpirationDate',
                    'active',
                )
                ->where('id', $id)   
                ->first();

                if(!empty($sql)) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El soporte no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el soporte',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function downloadTemplate(string $url){
            try {
                if (!Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->exists($url)) {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Se ha presentado un error al descargar la plantilla',
                                'detail' => 'La plantilla que intenta descargar no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
                return Storage::disk(env('EXTERNAL_FILES_DISK_NAME'))->download($url);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al descargar la plantilla',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>