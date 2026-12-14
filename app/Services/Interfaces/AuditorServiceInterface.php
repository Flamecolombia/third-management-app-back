<?php
    namespace App\Services\Interfaces;
    
    interface AuditorServiceInterface
    {
        function list(string $auditor, int $displayAll, int $getSpecific, int $getForms, int $getSupports);
        function create(array $auditor);
        function update(array $auditor, int $id);
        function delete(int $id);
        function get(int $id);
    }
?>