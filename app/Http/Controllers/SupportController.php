<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\SupportServiceImplement;
use Illuminate\Support\Facades\Log;

class SupportController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, SupportServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $support, int $displayAll, int $getSpecific){
        return $this->service->list($support, $displayAll, $getSpecific);
    }

    function create(){
        return $this->service->create($this->request->all());
    }

    function update(int $id){
        return $this->service->update($this->request->all(), $id);
    }

    function delete(int $id){
        return $this->service->delete($id);
    }

    function get(int $id){
        return $this->service->get($id);
    }

    function downloadTemplate(){
        $url = urldecode($this->request->query('url'));
        return $this->service->downloadTemplate($url);
    }
}
