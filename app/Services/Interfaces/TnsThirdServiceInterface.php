<?php
    namespace App\Services\Interfaces;
    
    interface TnsThirdServiceInterface
    {
        function list(string $tnsThird, int $displayAll, int $getSpecific);
        function getData(string $tnsThird);
    }
?>