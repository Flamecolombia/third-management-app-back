<?php
    namespace App\Services\Interfaces;
    
    interface AuditGroupServiceInterface
    {
        function list(string $thirdType, int $displayAll, int $getSpecific);
        function create(array $zone);
        function update(array $zone, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>