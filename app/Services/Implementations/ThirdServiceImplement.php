<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\ThirdServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{ Third, TnsThird, TnsThirdTypeColumn};
    use App\Validator\ThirdValidator;
    use App\Traits\{
        Commons,
        ThirdUtils
    };
    use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

    class ThirdServiceImplement implements ThirdServiceInterface {

        use Commons, ThirdUtils;

        private $third;
        private $validator;

        function __construct(ThirdValidator $validator){
            $this->third = new Third;
            $this->validator = $validator;
        }    

        function list(string $third, int $displayAll, int $getSpecific){
            try {
                $sql = collect();

                DB::connection('mysql')
                ->table('thirds')
                ->select([
                    'id',
                    'tns_id as tnsThird',
                    'nit',
                    'name',
                    'active',
                    DB::Raw('0 as hasTns')
                ])
                ->orderBy('id')
                ->chunk(200, function ($thirds) use ($sql) {

                    $tnsIds = $thirds
                        ->pluck('tnsThird')
                        ->filter()
                        ->unique()
                        ->values();

                    $tnsThirds = DB::connection(Config('envvars.tns_connection'))
                        ->table('TERCEROS')
                        ->select([
                            'TERID',
                            'NIT',
                            'NOMBRE',
                            'INACTIVO',
                        ])
                        ->whereIn('TERID', $tnsIds)
                        ->get()
                        ->keyBy('TERID');

                    $mapped = $thirds->map(function ($third) use ($tnsThirds) {
    
                        $tnsThird = $tnsThirds->get($third->tnsThird);

                        $third->nit = $tnsThird
                            ? $this->toUtf8($tnsThird->NIT)
                            : $third->nit;

                        $third->name = $tnsThird
                            ? $this->toUtf8($tnsThird->NOMBRE)
                            : $third->name;

                        $third->hasTns = $tnsThird
                            ? 1
                            : 0;

                        $third->active = $tnsThird
                            ? ($tnsThird->INACTIVO === 'S' ? 0 : 1)
                            : $third->active;

                        return $third;
                    });

                    $sql->push(...$mapped);
                });
                if (count($sql) > 0){
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay terceros para mostrar',
                                'detail' => 'Aun no ha registrado ningun tercero'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los terceros',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function create(array $third){
            try {
                $validation = $this->validate($this->validator, $third, null, 'registrar', 'tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $this->third::create([
                    'nit' => $third['nit'],
                    'name' => $third['name'],
                    'tns_id' => $third['tnsThird'],
                    'user' => $third['user'],
                ]);
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Tercero registrado con éxito',
                            'detail' => null
                        ]
                    ]
                ], Response::HTTP_OK);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al registrar el tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function update(array $third, int $id){
            try {
                $validation = $this->validate($this->validator, $third, $id, 'actualizar', 'tercero', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $sql = $this->third::find($id);
                if(!empty($sql)) {
                    $sql->nit = $third['nit'];
                    $sql->name = $third['name'];
                    $sql->tns_id = $third['tnsThird'];
                    $sql->user = $third['user'];
                    $sql->save();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tercero actualizado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al actualizar el tercero',
                                'detail' => 'El tercero no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Advertencia al actualizar el tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function delete(int $id){   
            try {
                $sql = $this->third::find($id);
                if(!empty($sql)) {
                    $sql->delete();
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Tercero eliminado con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el tercero',
                                'detail' => 'El tercero no existe'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                if ($e->getCode() !== "23000") {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Advertencia al eliminar el tercero',
                                'detail' => 'Si este problema persiste, contacte con un administrador'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No se permite eliminar el tercero',
                                'detail' => 'El tercero se encuentra asociada a otro registro'
                            ]
                        ]
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }
        }

        function get(int $id){
            try {
                $sql = $this->third::select(
                    'id',
                    'nit',
                    'name',
                    'tns_id as tnsThird',
                    'user',
                    'active'
                )
                ->where('id', $id)   
                ->first();
                if(!empty($sql)) {
                    if(!is_null($sql->tnsThird)) {
                        $tnsThirdTypesColumns = TnsThirdTypeColumn::pluck('column')->toArray();
                        $generalColumns = [
                            'NIT',
                            'NOMBRE',
                            'INACTIVO',
                        ];
                        $sqlColumns = array_merge($generalColumns, $tnsThirdTypesColumns);
                        $tnsThird = TnsThird::select($sqlColumns)
                        ->where('TERID', $sql->tnsThird)
                        ->first();
                        $thirdTypes = $this->getThirdTypes($tnsThird);
                        $sql->nit = $this->toUtf8($tnsThird->NIT);
                        $sql->name = !empty($tnsThird->NOMBRE) ? $this->toUtf8($tnsThird->NOMBRE) : $sql->name;
                        $sql->active = $tnsThird->INACTIVO === 'S' ? 0 : 1;
                        $sql->thirdTypes = $thirdTypes;
                    } else {
                        $sql->thirdTypes = [];
                    }
                    return response()->json([

                        'data' => $sql
                    ], Response::HTTP_OK);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'El tercero no existe',
                                'detail' => 'por favor recargue la página'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al buscar el tercero',
                            'detail' => 'Si este problema persiste, contacte con un administrador'.$e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function createInBatch(array $data){
            try {
                $validation = $this->validate($this->fileValidator, $data, null, 'registrar', 'terceros', null);
                if ($validation['success'] === false) {
                    return response()->json([
                        'message' => $validation['message']
                    ], Response::HTTP_BAD_REQUEST);
                }
                $content = file_get_contents($data['file']);
                $header = $this->third->getFillable();
                if(!empty($content)) {
                    $lines = explode(PHP_EOL, $content);
                    $countLines = count($lines);
                    $dataInsert = [];
                    for ($i = 0; $i < $countLines; $i++) {
                        if(trim(strlen($lines[$i])) === 0) {
                            return response()->json([
                                'message' => [
                                    [
                                        'text' => 'Se ha presentado un error al registrar los terceros',
                                        'detail' => 'La linea "'.($i+1).'" del archivo no tiene data'
                                    ]
                                ]
                            ], Response::HTTP_BAD_REQUEST);
                        }
                        $arrayData = explode(',', $lines[$i]);
                        if(count($arrayData) !== 5) {
                            return response()->json([
                                'message' => [
                                    [
                                        'text' => 'Se ha presentado un error al registrar los terceros',
                                        'detail' => 'La linea "'.($i+1).'" del archivo tiene mas o menos columnas de las requeridas'
                                    ]
                                ]
                            ], Response::HTTP_BAD_REQUEST);
                        }
                        $arrayData = str_replace(array("SI", "NO"), array(1, 0), $arrayData);
                        array_unshift($arrayData, null);
                        array_push($arrayData, 1);
                        $arrayInsert = array_combine($header, $arrayData);
                        $validation = $this->validate($this->basicValidator, $arrayInsert, null, 'registrar', 'terceros', ($i+1));
                        if ($validation['success'] === false) {
                            return response()->json([
                                'message' => $validation['message']
                            ], Response::HTTP_BAD_REQUEST);
                        }
                        $dataInsert[] = $arrayInsert;
                    }
                    $this->third::upsert($dataInsert,
                        ['nit'],
                        ['name', 'customer', 'associated', 'contractor']
                    );
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Terceros registrados con éxito',
                                'detail' => null
                            ]
                        ]
                    ], Response::HTTP_OK);                    
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'Se ha presentado un error al registrar los terceros',
                                'detail' => 'El archivo cargado no presenta data'
                            ]
                        ]
                    ], Response::HTTP_BAD_REQUEST);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al registrar los terceros',
                            'detail' => 'Si este problema persiste, contacte con un administrador'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>