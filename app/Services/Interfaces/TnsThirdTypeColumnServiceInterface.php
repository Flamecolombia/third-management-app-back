<?php
    namespace App\Services\Interfaces;
    
    interface TnsThirdTypeColumnServiceInterface
    {
        function list(string $ids, int $displayAll, int $getSpecific);
    }
?>