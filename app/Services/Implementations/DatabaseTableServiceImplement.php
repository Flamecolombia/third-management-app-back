<?php
    namespace App\Services\Implementations;
    use App\Services\Interfaces\DatabaseTableServiceInterface;
    use Symfony\Component\HttpFoundation\Response;
    use App\Models\{ DatabaseTable };
    use App\Traits\Commons;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

    class DatabaseTableServiceImplement implements DatabaseTableServiceInterface {

        use Commons;

        private $databaseTable;

        function __construct(){
            $this->databaseTable = new DatabaseTable;
        }    

        function list(string $databaseTable, int $displayAll, int $getSpecific){
            try {
                $databaseTables = explode(',', urldecode($databaseTable));
                $connections = config('database.connections');
                $cases = '';
                foreach ($connections as $key => $value) {
                    $connectionName = $key;
                    $connectionCaptionName = !empty($value['caption_name']) ? $value['caption_name'] : 'Nombre de conexión no asignada';
                    $cases .= 'WHEN "'. $connectionName.'" THEN "'.$connectionCaptionName.'" ';
                }
                $sql = $this->databaseTable::from('database_tables as dt')
                ->select(
                    'dt.id',
                    DB::raw('CONCAT(
                        dt.table_name,
                        " (",
                        CASE dt.connection '.$cases.'
                            ELSE "Base de datos desconocida"
                        END,
                        ")"
                    ) AS `table`'),
                    'dt.active'
                )
                ->when($getSpecific === 1, function ($query) use ($databaseTables) {
                    return $query->whereIn('dt.id', $databaseTables);
                })
                ->when($displayAll !== 1  , function ($query) use ($databaseTables) {
                    return $query->where(function ($query) use ($databaseTables) {
                        $query->where('dt.active', 1)
                            ->orWhereIn('dt.id', $databaseTables);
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
                                'text' => 'No hay resgistros para mostrar',
                                'detail' => 'Aún no ha registrado ninguna tabla'
                            ]
                        ]
                    ], Response::HTTP_NOT_FOUND);
                }
            } catch (\Throwable $e) {
                Log::info($e->getMessage());
                return response()->json([
                    'message' => [
                        [
                            'text' => 'Se ha presentado un error al cargar las tablas',
                            'detail' => 'intente recargando la página'
                        ]
                    ]
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
    }
?>