<?php
    namespace App\Services\Interfaces;
    
    interface SupportServiceInterface
    {
        function list(string $support, int $displayAll, int $getSpecific);
        function create(array $support);
        function update(array $support, int $id);
        function delete(int $id); 
        function get(int $id);
        function downloadTemplate(string $url);
    }
?>