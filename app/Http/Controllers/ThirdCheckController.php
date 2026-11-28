<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\ThirdCheckServiceImplement;

class ThirdCheckController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, ThirdCheckServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $thirdCheck, int $displayAll, int $getSpecific, int $getSupports, int $getForms){
        return $this->service->list($thirdCheck, $displayAll, $getSpecific, $getSupports, $getForms);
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

    function getDocument(int $id){
        return $this->service->getDocument($id);
    }
}
