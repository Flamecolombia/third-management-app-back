<?php
    namespace App\Services\Interfaces;
    
    interface ThirdDataAuditServiceInterface
    {
        function list(int $getAllStatus);
        /* function create(array $role);
        function update(array $role, int $id);
        function delete(int $id); 
        function get(int $id); */
    }
?>