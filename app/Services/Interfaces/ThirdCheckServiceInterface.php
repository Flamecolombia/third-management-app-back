<?php
    namespace App\Services\Interfaces;
    
    interface ThirdCheckServiceInterface
    {
        function list(string $thirdCheck, int $displayAll, int $getSpecific, int $getSupports, int $getForms);
        function create(array $thirdCheck);
        function update(array $thirdCheck, int $id);
        function delete(int $id); 
        function get(int $id);
        function getDocument(int $id);
    }
?>