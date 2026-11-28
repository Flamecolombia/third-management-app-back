<?php
    namespace App\Services\Interfaces;
    
    interface FormServiceInterface
    {
        function list(string $form, int $displayAll, int $getSpecific);
        function create(array $form);
        function update(array $form, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>