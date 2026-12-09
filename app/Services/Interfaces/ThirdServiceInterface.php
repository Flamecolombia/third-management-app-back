<?php
    namespace App\Services\Interfaces;
    
    interface ThirdServiceInterface
    {
        function list(string $third, int $displayAll, int $getSpecific);
        function create(array $third);
        function update(array $third, int $id);
        function delete(int $id); 
        function get(int $id);
        function createInBatch(array $data);
    }
?>