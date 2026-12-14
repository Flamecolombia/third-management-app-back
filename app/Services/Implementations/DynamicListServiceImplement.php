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
            $dynamicListName = '';
            try {
                $dynamicList = $data['dynamicList'];
                $metadata = $this->dynamicList::select(
                    'dt.table_name as tableName',
                    'dt.label as labelColumn',
                    'dt.value as valueColumn',
                    'dt.active_column as activeColumn',
                    'dt.active_type as activeType',
                    'dt.active_true_value as activeTrueValue',
                    'dt.active_false_value as activeFalseValue',
                    'dt.connection as connection',
                    'dl.name as dynamicListName'
                )
                ->from('dynamic_lists as dl')
                ->join('database_tables as dt', 'dl.database_table', 'dt.id')
                ->where('dl.id', $dynamicList)
                ->first();

                $mainTable = trim($metadata->tableName);
                $connection = trim($metadata->connection);

                $label = trim($metadata->labelColumn);
                $value = trim($metadata->valueColumn);
                $activeColumn =  trim($metadata->activeColumn ?? '');
                $activeType = trim($metadata->activeType ?? '');
                $activeTrueValue = $metadata->activeTrueValue;
                $dynamicListName = $metadata->dynamicListName;

                $activeTypesConvertions = [
                    'int' => 'FILTER_VALIDATE_INT',
                    'bool' => 'FILTER_VALIDATE_BOOLEAN',
                ];

                $filters = DatabaseTableDynamicList::from('database_tables_dynamic_lists as dtdl')
                ->select(
                    'dt.table_name as joinedTable',
                    'dtdl.id as filterReference'
                )
                ->join('database_tables as dt', 'dtdl.database_table','dt.id')
                ->where('dtdl.dynamic_list', $dynamicList)
                ->get();
                $whereConditions = [];
                foreach ($filters as $filter) {
                    $conditionValue = $data['filters'][$filter['filterReference']] ?? '';
                    $whereConditions[] = [
                        'condition' => 'mt.'.$filter['joinedTable'],
                        'value' => $conditionValue,
                    ];
                }

                $activeSelect = !empty($activeColumn) 
                ? 'mt.' . strtoupper($activeColumn) . ' as ' . $activeColumn 
                : DB::raw('1 as "ACTIVE"');

                $valueToAdd = isset($data['value']) ? $data['value'] : null;

                $sql = DB::connection($connection)
                ->table($mainTable. ' as mt')
                ->select(
                    'mt.'.$label.' as label',
                    'mt.'.$value.' as value',
                    $activeSelect
                )
                ->when(!empty($activeColumn), function ($query) use ($activeColumn, $activeTrueValue, $value, $valueToAdd) {
                    $activeTrueValue = json_decode($activeTrueValue);
                    $activeColumn = 'mt.'.$activeColumn;
                    $query->where(function ($q) use ($activeColumn, $activeTrueValue) {
                        foreach ($activeTrueValue as $item) {
                            if ($item === null) {
                                $q->orWhereNull($activeColumn);
                            } else {
                                $q->orWhere($activeColumn, $item);
                            }
                        }
                    })->orWhere($value, $valueToAdd);
                })
                ->when(count($whereConditions) > 0, function ($query) use ($whereConditions) {
                    foreach ($whereConditions as $condition) {
                        return $query->where($condition['condition'], $condition['value']);
                    }
                })
                ->get();

                $activeColumName = 'active';
                $activeColumValue = 1;
                if(count($sql) > 0) {
                    $first = $sql->first();
                    $attributes = $first ? get_object_vars($first) : [];
                    $activeColumName = array_key_last($attributes);
                    $activeColumValue = $attributes[$activeColumName];
                }
                return response()->json([
                    'data' => [
                        'data' => $sql,
                        'activeLabel' => $activeColumName,
                        'activeValue' => $activeColumValue,
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar la lista dinámica ('.$dynamicListName.')',
                            'detail' => 'Por favor, informe a un administrador',
                            'error' => $e->getMessage().' '.$e->getLine()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }

        }
    }
?>