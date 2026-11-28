<?php
    namespace App\Services\Interfaces;
    
    interface ThirdRegistrationServiceInterface
    {
        function list(string $thirdRegistration, int $displayAll, int $getSpecific);
        function create(array $thirdRegistration);
        function update(array $thirdRegistration, int $id);
        function delete(int $id);
        function get(int $id);
    }
?>