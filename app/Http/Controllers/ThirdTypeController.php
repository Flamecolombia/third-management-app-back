<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\ThirdTypeServiceImplement;

class ThirdTypeController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, ThirdTypeServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(
        string $thirdType,
        int $displayAll,
        int $getSpecific,
        int $getSupports,
        int $getForms,
        int $getThirdCheks,
        int $getAuditGroups
    ) {
        return $this->service->list(
            $thirdType,
            $displayAll,
            $getSpecific,
            $getSupports,
            $getForms,
            $getThirdCheks,
            $getAuditGroups
        );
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
}
