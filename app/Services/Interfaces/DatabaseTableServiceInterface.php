<?php
    namespace App\Services\Interfaces;
    
    interface DatabaseTableServiceInterface
    {
        function list(string $databaseTable, int $displayAll, int $getSpecific);
    }
?>