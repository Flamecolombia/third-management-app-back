<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\ThirdDataEntryProcessServiceImplement;

class ThirdDataEntryProcessController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, ThirdDataEntryProcessServiceImplement $service) { 
         $this->service = $service;
         $this->request = $request;
    }

    function list(){
        return $this->service->list();
    }

    function get(int $id){
        return $this->service->get($id);
    }

    function update(){
        return $this->service->update($this->request->all(), $this->request->ip());
    }

    function downloadFile(){
        $url = urldecode($this->request->query('url'));
        return $this->service->downloadFile($url);
    }
}
