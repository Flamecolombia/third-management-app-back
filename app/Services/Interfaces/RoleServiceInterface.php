<?php
    namespace App\Services\Interfaces;
    
    interface RoleServiceInterface
    {
        function list(string $role, int $displayAll, int $getSpecific);
        function create(array $role);
        function update(array $role, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>