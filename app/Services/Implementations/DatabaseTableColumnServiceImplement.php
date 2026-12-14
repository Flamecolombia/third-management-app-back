<?php
    namespace App\Services\Implementations;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{DatabaseTableColumn};
    use App\Services\Interfaces\DatabaseTableColumnServiceInterface;
    use App\Traits\Commons;
    use Illuminate\Support\Facades\DB;
    
    class DatabaseTableColumnServiceImplement implements DatabaseTableColumnServiceInterface {

        use Commons;

        private $databaseTableColumn;

        function __construct(){
            $this->databaseTableColumn = new DatabaseTableColumn;
        }    

        function list(string $databaseTableColumn, int $displayAll, int $getSpecific){
            try {
                $databaseTableColumns = explode(',', urldecode($databaseTableColumn));
                $sql = $this->databaseTableColumn->select(
                    'id',
                    DB::raw('CONCAT(column_name, " (", table_name, ")") as name'),
                    'active'
                )
                ->when($getSpecific === 1, function ($query) use ($databaseTableColumns) {
                    return $query->whereIn('id', $databaseTableColumns);
                })
                ->when($displayAll !== 1  , function ($query) use ($databaseTableColumns) {
                    return $query->where(function ($query) use ($databaseTableColumns) {
                        $query->where('active', 1)
                            ->orWhereIn('id', $databaseTableColumns);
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
                                'text' => 'No hay registros para mostrar',
                                'detail' => 'Aún no ha registrado ninguna columna'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las columnas',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>