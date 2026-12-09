<?php
    namespace App\Services\Interfaces;
    
    interface DatabaseTableColumnServiceInterface
    {
        function list(string $databaseTableColumn, int $displayAll, int $getSpecific);
    }
?>