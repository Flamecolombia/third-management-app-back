<?php
    namespace App\Services\Interfaces;
    
    interface DynamicListServiceInterface
    {
        function list(string $dynamicList, int $displayAll, int $getSpecific, int $getFilters);
        function create(array $dynamicList);
        function update(array $dynamicList, int $id);
        function delete(int $id); 
        function get(int $id);
        function getCustomList(array $data);
    }
?>