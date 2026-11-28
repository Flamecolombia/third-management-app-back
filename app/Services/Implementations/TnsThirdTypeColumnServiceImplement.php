<?php
    namespace App\Services\Implementations;


    use App\Services\Interfaces\TnsThirdTypeColumnServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\TnsThirdTypeColumn;

    class TnsThirdTypeColumnServiceImplement implements TnsThirdTypeColumnServiceInterface {

        private $tnsThirdType;

        function __construct(){
            $this->tnsThirdType = new TnsThirdTypeColumn;
        }

        function list(string $ids, int $displayAll, int $getSpecific){
            try {
                $tnsThirdType = explode(',', urldecode($ids));
                $sql = $this->tnsThirdType->from('tns_third_type_columns as tt')
                ->select(
                    'tt.id',
                    'tt.name',
                    'tt.column',
                    'tt.active'
                )
                ->when($getSpecific === 1, function ($query) use ($tnsThirdType) {
                    return $query->whereIn('tt.id', $tnsThirdType);
                })
                ->when($displayAll !== 1  , function ($query) use ($tnsThirdType) {
                    return $query->where(function ($query) use ($tnsThirdType) {
                        $query->where('tt.active', 1)
                            ->orWhereIn('tt.id', $tnsThirdType);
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
                                'text' => 'No hay columnas de tipo tercero para mostrar',
                                'detail' => 'Aún no se ha agregado ningun registro'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las columnas de tipo tercero',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>