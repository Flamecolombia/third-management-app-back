<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\ThirdDataAuditServiceImplement;

class ThirdDataAuditController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, ThirdDataAuditServiceImplement $service) {
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $getAllStatus){
        return $this->service->list((int) $getAllStatus);
    }

    function get(int $id){
        return $this->service->get($id);
    }

    function review(){
        return $this->service->review($this->request->all());
    }

    function downloadFile(){
        $url = urldecode($this->request->query('url'));
        return $this->service->downloadFile($url);
    }

    function getCheckDocument(int $id){
        return $this->service->getCheckDocument($id);
    }
}
