<?php
    namespace App\Services\Interfaces;
    
    interface AuthServiceInterface
    {
        function getActiveToken();
        function login(string $documentNumber, string $password);
        function thirdLogin(string $code, string $nit);
        function logout();  
    }
?>