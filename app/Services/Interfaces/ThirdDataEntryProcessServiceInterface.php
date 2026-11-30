<?php
    namespace App\Services\Interfaces;
    
    interface ThirdDataEntryProcessServiceInterface
    {
        function getData(string $nit, string $code);
    }
?>