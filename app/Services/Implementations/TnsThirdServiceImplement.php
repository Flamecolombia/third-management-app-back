<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\TnsThirdServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{ TnsThird, TnsThirdTypeColumn};
    use App\Traits\{
        Commons,
        ThirdUtils
    };
use Illuminate\Support\Facades\Log;

    class TnsThirdServiceImplement implements TnsThirdServiceInterface {

        use Commons, ThirdUtils;

        private $tnsThird;

        function __construct(){
            $this->tnsThird = new TnsThird;
        }

        function list(string $third, int $displayAll, int $getSpecific){
            try {
                $thirds = explode(',', $third);
                $sql = collect();
                $this->tnsThird::select([
                    'TERID as id',
                    'NOMBRE as name',
                    'NIT as nit',
                    'INACTIVO as active'
                ])
                ->when($getSpecific === 1, function ($query) use ($thirds) {
                    return $query->whereIn('TERID', $thirds);
                })
                ->when($displayAll !== 1  , function ($query) use ($thirds) {
                    return $query->where(function ($query) use ($thirds) {
                        $query->where('INACTIVO', '<>', 'S')
                            ->orWhereIn('TERID', $thirds);
                    });
                })
                ->orderBy('NOMBRE', 'asc')
                ->chunk(200, function ($thirds) use ($sql) {
                    $mapped = $thirds->map(function ($third) {
                        $nit = $this->toUtf8($third->nit);
                        $name = $this->toUtf8($third->name);
                        $third->nit = $nit;
                        $third->name = $nit.' | '.$name;
                        $third->active = $third->active === 'S' ? 0 : 1;
                        return $third;
                    });
                    $sql->push(...$mapped);
                });
                if (count($sql) > 0){
                    return response()->json([
                        'data' => $sql
                    ], Response::HTTP_OK, [], JSON_INVALID_UTF8_SUBSTITUTE);
                } else {
                    return response()->json([
                        'message' => [
                            [
                                'text' => 'No hay terceros de tns para mostrar',
                                'detail' => 'Aun no ha registrado ningun tercero'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los terceros de tns',
                            'detail' => 'intente recargando la página',
                            'message' => $e->getMessage()
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        function getData(string $tnsThird){
            try {
                $tnsThirdTypesColumns = TnsThirdTypeColumn::pluck('column')->toArray();
                $selectColumns = array_merge($tnsThirdTypesColumns, [
                    'NOMBRE',
                    'NIT',
                    'EMAIL',
                    'INACTIVO'
                ]);
                $tnsThird = $this->tnsThird::select($selectColumns)
                ->where('TERID', $tnsThird)
                ->first();
                $data = [];
                if (!is_null($tnsThird)) {
                    $thirdTypes = $this->getThirdTypes($tnsThird);
                    $data = [
                        'nit' => $this->toUtf8($tnsThird->NIT),
                        'name' => $this->toUtf8($tnsThird->NOMBRE),
                        'email' => $this->toUtf8($tnsThird->EMAIL),
                        'thirdTypes' => $thirdTypes,
                        'active' => $tnsThird->INACTIVO === 'S' ? 0 : 1,
                    ];
                }
                return response()->json([
                    'data' => $data
                ], Response::HTTP_OK, [], JSON_INVALID_UTF8_SUBSTITUTE);
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar los tiposde tercero',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>
