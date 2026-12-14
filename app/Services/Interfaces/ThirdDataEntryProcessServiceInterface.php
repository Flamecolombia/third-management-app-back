<?php
    namespace App\Services\Interfaces;
    
    interface ThirdDataEntryProcessServiceInterface
    {
        function list();
        function get(int $id);
        function update(array $data, string $ip);
        function downloadFile(string $url);
    }
?>