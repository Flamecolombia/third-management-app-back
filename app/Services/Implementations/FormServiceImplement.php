<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\FormServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{DynamicListForm, FilterForm, Form, FormDatabaseTableColumn};
    use App\Validator\FormValidator;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

    class FormServiceImplement implements FormServiceInterface {

        use Commons;

        private $form;
        private $validator;

        function __construct(FormValidator $validator){
            $this->form = new Form;
            $this->validator = $validator;
        }    

        function list(string $form, int $displayAll, int $getSpecific){
            try {
                $forms = explode(',', urldecode($form));
                $sql = $this->form::from('forms as f')
                ->select(
                    'f.id',
                    'f.name',
                    'f.version',
                    'f.active'
                )
                ->when($getSpecific === 1, function ($query) use ($forms) {
                    return $query->whereIn('if.d', $forms);
                })
                ->when($displayAll !== 1  , function ($query) use ($forms) {
                    return $query->where(function ($query) use ($forms) {
                        $query->where('f.active', 1)
                            ->orWhereIn('f.id', $forms);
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
                                'text' => 'No hay formularios para mostrar',
                                'detail' => 'Aún no ha registrado ningun formulario'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los formularios',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }


        function create(array $form){
            try {
                $validation = $this->validate($this->validator, $form, null, 'registrar', 'formulario', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                DB::beginTransaction();
                $sql = $this->form::create([
                    'name' => $form['name'],
                    'version' => $form['version'],
                    'structure' => $form['structure'],
                    'active' => $form['active'],
                ]);
                $formId = $sql->id;
                $dynamicLists = isset($form['dynamicLists']) && is_array($form['dynamicLists']) ? $form['dynamicLists'] : [];
                if(count($dynamicLists) > 0) {
                    $arrayDynamicLists = [];
                    $arrayFilters = [];
                    foreach ($dynamicLists as $keyDynamicList => $valueDynamicList) {
                        if(!empty($valueDynamicList['dynamicList'])) {
                            $arrayDynamicLists[] = [
                                'dynamic_list' => $valueDynamicList['dynamicList'],
                                'form' => $formId,
                                'element'=> $keyDynamicList,
                                'created_at' => now()
                            ];
                        }
                        $filters = isset($valueDynamicList['filters']) ? $valueDynamicList['filters'] : [];
                        if(is_array($filters) && count($filters) > 0) {
                            foreach ($filters as $keyFilter => $valueFilter) {
                                $arrayFilters[] = [
                                    'referenceElement' => $keyDynamicList,
                                    'filterElement' => $valueFilter,
                                    'filter' => $keyFilter,
                                ];
                            }
                        }
                    }
                    DynamicListForm::insert($arrayDynamicLists);
                    $formElements = array_keys($dynamicLists);
                    $sqlDynamicLists = DynamicListForm::select('id', 'element')
                    ->where('form', $formId)
                    ->whereIn('element', $formElements)
                    ->get()
                    ->toArray();
                    $sqlDynamicLists = array_column($sqlDynamicLists, 'id', 'element');
                    $arrayFilterIds = [];
                    foreach ($arrayFilters as $value) {
                        $arrayFilterIds[] = [
                            'dynamic_list_form' => $sqlDynamicLists[$value['referenceElement']],
                            'filter' => $value['filter'],
                            'element' => $value['filterElement'],
                            'created_at' => now()
                        ];
                    }
                    FilterForm::insert($arrayFilterIds);
                }
                if(count($form['databaseTableColumns']) > 0) {
                    $databaseTableColumns = collect($form['databaseTableColumns'])
                    ->filter(fn($value) => !is_null($value) && $value !== '')
                    ->map(fn($value, $key) => [
                        'form' => $formId,
                        'database_table_column' => $value,
                        'element' => $key,
                        'created_at' => now(),
                    ])
                    ->values()
                    ->toArray();
                    FormDatabaseTableColumn::insert($databaseTableColumns);
                }
                
                DB::commit();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Formulario registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el formulario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $form, int $id){
            try {
                $validation = $this->validate($this->validator, $form, $id, 'actualizar', 'formulario', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->form::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    $sql->name = $form['name'];
                    $sql->version = $form['version'];
                    $sql->structure = $form['structure'];
                    $sql->active = $form['active'];
                    $sql->save();
                    DynamicListForm::where('form', $id)->delete();
                    $dynamicLists = isset($form['dynamicLists']) && is_array($form['dynamicLists']) ? $form['dynamicLists'] : [];
                    if(count($dynamicLists) > 0) {
                        $arrayDynamicLists = [];
                        $arrayFilters = [];
                        foreach ($dynamicLists as $keyDynamicList => $valueDynamicList) {
                            if(!empty($valueDynamicList['dynamicList'])) {
                                $arrayDynamicLists[] = [
                                    'dynamic_list' => $valueDynamicList['dynamicList'],
                                    'form' => $id,
                                    'element'=> $keyDynamicList,
                                    'created_at' => now()
                                ];
                            }
                            $filters = isset($valueDynamicList['filters']) ? $valueDynamicList['filters'] : [];
                            if(is_array($filters) && count($filters) > 0) {
                                foreach ($filters as $keyFilter => $valueFilter) {
                                    $arrayFilters[] = [
                                        'referenceElement' => $keyDynamicList,
                                        'filterElement' => $valueFilter,
                                        'filter' => $keyFilter,
                                    ];
                                }
                            }
                        }
                        DynamicListForm::insert($arrayDynamicLists);
                        $formElements = array_keys($dynamicLists);
                        $sqlDynamicLists = DynamicListForm::select('id', 'element')
                        ->where('form', $id)
                        ->whereIn('element', $formElements)
                        ->get()
                        ->toArray();
                        $sqlDynamicLists = array_column($sqlDynamicLists, 'id', 'element');
                        $arrayFilterIds = [];
                        foreach ($arrayFilters as $value) {
                            $arrayFilterIds[] = [
                                'dynamic_list_form' => $sqlDynamicLists[$value['referenceElement']],
                                'filter' => $value['filter'],
                                'element' => $value['filterElement'],
                                'created_at' => now()
                            ];
                        }
                        FilterForm::insert($arrayFilterIds);
                    }
                    FormDatabaseTableColumn::where('form', $id)->delete();
                    if(count($form['databaseTableColumns']) > 0) {
                        $databaseTableColumns = collect($form['databaseTableColumns'])
                        ->filter(fn($value) => !is_null($value) && $value !== '')
                        ->map(fn($value, $key) => [
                            'form' => $id,
                            'database_table_column' => $value,
                            'element' => $key,
                            'created_at' => now(),
                        ])
                        ->values()
                        ->toArray();
                        FormDatabaseTableColumn::insert($databaseTableColumns);
                    }
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Formulario actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el registro',
                                'detail' => 'El formulario no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el formulario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){
            try {
                $sql = $this->form::find($id);
                if(!empty($sql)) {
                    DB::beginTransaction();
                    DynamicListForm::where('form', $id)->delete();
                    $sql->delete();
                    DB::commit();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Formulario eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el registro',
                                'detail' => 'El formulario no existe'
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
                                'text' => 'Advertencia al eliminar el formulario',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el registro',
                                'detail' => 'El formulario se encuentra asociado a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->form::select(
                    'id',
                    'name',
                    'version',
                    'structure',
                    'active',
                )
                ->where('id', $id)   
                ->first();
                $sqlDynamicLists = DynamicListForm::with([
                    'filters:id,dynamic_list_form,filter,element'
                ])
                ->where('form', $id)
                ->get();
                $dynamicLists = [];
                foreach ($sqlDynamicLists as $item) {
                    $filtersMap = [];

                    foreach ($item->filters as $filterRow) {
                        $filtersMap[(string) $filterRow->filter] = $filterRow->element;
                    }

                    $dynamicLists[$item->element] = [
                        'dynamicList' => $item->dynamic_list,
                        'filters'     => $filtersMap,
                    ];
                }
                $sql->dynamicLists = $dynamicLists;
                $queryColumns =  FormDatabaseTableColumn::select(
                    'element',
                    'database_table_column'
                )
                ->where('form', $id)
                ->get();
                $resulColumns = $queryColumns->pluck('database_table_column', 'element')->toArray();
                $sql->databaseTableColumns = $resulColumns;
                if(!empty($sql)) {
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El formulario no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al consultar el formulario',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>