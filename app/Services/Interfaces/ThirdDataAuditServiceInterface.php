<?php
namespace App\Services\Interfaces;

interface ThirdDataAuditServiceInterface
{
    function list(int $getAllStatus);
    function get(int $id);
    function review(array $data);
    function downloadFile(string $url);
    function getCheckDocument(int $id);
}
