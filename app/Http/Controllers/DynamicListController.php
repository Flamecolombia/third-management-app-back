<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\DynamicListServiceImplement;

class DynamicListController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, DynamicListServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $dynamicList, int $displayAll, int $getSpecific, int $getFilters){
        return $this->service->list($dynamicList, $displayAll, $getSpecific, $getFilters);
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

    function getCustomList(){
        return $this->service->getCustomList($this->request->all());
    }
}
