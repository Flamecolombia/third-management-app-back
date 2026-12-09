<?php
    namespace App\Services\Interfaces;
    
    interface ThirdTypeServiceInterface
    {
        function list(
            string $thirdType,
            int $displayAll,
            int $getSpecific,
            int $getSupports,
            int $getForms,
            int $getThirdCheks,
            int $getAuditGroups,
        );
        function create(array $zone);
        function update(array $zone, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>