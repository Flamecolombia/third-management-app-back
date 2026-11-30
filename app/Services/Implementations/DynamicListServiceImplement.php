<?php
    namespace App\Services\Implementations;

    use App\Models\DatabaseTableDynamicList;
    use App\Services\Interfaces\DynamicListServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\DynamicList;
    use App\Validator\DynamicListValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Log;

    class DynamicListServiceImplement implements DynamicListServiceInterface {

        use Commons;

        private $dynamicList;
        private $validator;

        function __construct(DynamicListValidator $validator){
            $this->dynamicList = new DynamicList();
            $this->validator = $validator;
        }

        function list(string $dynamicList, int $displayAll, int $getSpecific, int $getFilters){
            try {
                $dynamicList = explode(',', urldecode($dynamicList));
                $connections = config('database.connections');
                $cases = '';
                foreach ($connections as $key => $value) {
                    $connectionName = $key;
                    $connectionCaptionName = !empty($value['caption_name']) ? $value['caption_name'] : 'Nombre de conexión no asignada';
                    $cases .= 'WHEN "'. $connectionName.'" THEN "'.$connectionCaptionName.'" ';
                }
                $sql = $this->dynamicList::from('dynamic_lists as dl')
                ->select(
                    'dl.id',
                    'dl.name',
                    DB::raw('CONCAT(
                        dt.table_name,
                        " (",
                        CASE dt.connection '.$cases.'
                            ELSE "Base de datos desconocida"
                        END,
                        ")"
                    ) as `databaseTable`'),
                    'dl.active'
                )
                ->join('database_tables as dt', 'dl.database_table', '=', 'dt.id')
                ->when($getSpecific === 1, function ($query) use ($dynamicList) {
                    return $query->whereIn('dl.id', $dynamicList);
                })
                ->when($displayAll !== 1  , function ($query) use ($dynamicList) {
                    return $query->where(function ($query) use ($dynamicList) {
                        $query->where('dl.active', 1)
                            ->orWhereIn('dl.id', $dynamicList);
                    });
                })
                ->get();

                if (count($sql) > 0){
                    if($getFilters === 1) {
                        $sql->each(function ($item) {
                            $item->filters = $item->databaseTables()
                            ->get()
                            ->makeHidden('pivot');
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
                                'detail' => 'Aún no ha registrado ninguna lista dinámica'
                            ]
                        ],
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las listas dinámicas',
                            'detail' => 'intente recargando la página'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }


        function create(array $dynamicList){
            try {
                $validation = $this->validate($this->validator, $dynamicList, null, 'registrar', 'lista dinámica', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $query = $this->dynamicList::create([
                    'name' => $dynamicList['name'],
                    'database_table' => $dynamicList['databaseTable'],
                    'active' => $dynamicList['active'],
                ]);
                $dynamicListId = $query->id;
                if(isset($dynamicList['filters']) && count($dynamicList['filters']) > 0) {
                    $filters = collect($dynamicList['filters'])->map(fn($value) => [
                        'dynamic_list' => $dynamicListId,
                        'database_table' => $value['table'],
                        'column' => $value['column'],
                        'created_at' => NOW(),
                    ])->toArray();
                    DatabaseTableDynamicList::insert($filters);
                }
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Lista dinámica registrada con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar la lista dinámica',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $dynamicList, int $id){
            try {
                $validation = $this->validate($this->validator, $dynamicList, $id, 'actualizar', 'lista dinámica', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->dynamicList::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    $sql->name = $dynamicList['name'];
                    $sql->database_table = $dynamicList['databaseTable'];
                    $sql->active = $dynamicList['active'];
                    DatabaseTableDynamicList::where('dynamic_list', $id)->delete();
                    Log::info($dynamicList);
                    if(isset($dynamicList['filters']) && count($dynamicList['filters']) > 0) {
                        $filters = collect($dynamicList['filters'])->map(fn($value) => [
                            'dynamic_list' => $id,
                            'database_table' => $value['table'],
                            'column' => $value['column'],
                            'created_at' => NOW(),
                        ])->toArray();
                        DatabaseTableDynamicList::insert($filters);
                    }
                    $sql->save();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Lista dinámica actualizada con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                    
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el registro',
                                'detail' => 'La lista dinámica no existe'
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
                                'text' => 'Advertencia al actualizar la lista dinámica',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar la lista dinámica',
                                'detail' => 'La lista o uno de sus filtros se encuentran asociados a un formulario'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function delete(int $id){
            try {
                $sql = $this->dynamicList::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    DatabaseTableDynamicList::where('dynamic_list', $id)->delete();
                    $sql->delete();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Lista dinámica eliminada con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el registro',
                                'detail' => 'La lista dinámica no existe'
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
                                'text' => 'Advertencia al eliminar la lista dinámica',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar la lista dinámica',
                                'detail' => 'La lista o uno de sus filtros se encuentran asociados a un formulario'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->dynamicList::select(
                    'id',
                    'name',
                    'database_table as databaseTable',
                    'active'
                )
                ->where('id', $id)   
                ->first();
                if(!empty($sql)) {
                    $sql->filters = $sql->databaseTables()
                    ->get()
                    ->makeHidden('pivot')
                    ->map(function ($item) {
                        return [
                            'table' => $item->id,
                            'column' => $item->column,
                        ];
                    });
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'La lista dinámica no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar la lista dinámica',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function getCustomList(array $data){
            try {
                $dynamicList = $data['dynamicList'];
                $metadata = $this->dynamicList::select(
                    'dt.table_name as tableName',
                    'dt.label as labelColumn',
                    'dt.value as valueColumn',
                    'dt.active_column as activeColumn',
                    'dt.active_true_value as activeTrueValue',
                    'dt.active_false_value as activeFalseValue',
                    'dt.connection as connection'
                )
                ->from('dynamic_lists as dl')
                ->join('database_tables as dt', 'dl.database_table', 'dt.id')
                ->where('dl.id', $dynamicList)
                ->first();

                $mainTable = trim($metadata->tableName);
                $connection = trim($metadata->connection);

                $label = trim($metadata->labelColumn);
                $value = trim($metadata->valueColumn);
                $activeColumn =  trim($metadata->activeColumn ?? '');;
                $activeTrueValue = trim($metadata->activeTrueValue ?? '');

                $sql = DB::connection($connection)
                ->table($mainTable. ' as mt')
                ->select(
                    $label.' as label',
                    $value.' as value'
                )
                ->when(!empty($activeColumn), function ($query) use ($activeColumn, $activeTrueValue) {
                    return $query->where('mt.'.$activeColumn , $activeTrueValue);
                })
                ->get();
                return response()->json([
                    'data' => $sql
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar los datos de listas dinámicas',
                            'detail' => $e->getMessage()// 'Por favor, informe a un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

        }
    }
?>