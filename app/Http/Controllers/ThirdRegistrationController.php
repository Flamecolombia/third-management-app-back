<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\ThirdRegistrationServiceImplement;

class ThirdRegistrationController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, ThirdRegistrationServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $thirdRegistration, int $displayAll, int $getSpecific){
        return $this->service->list($thirdRegistration, $displayAll, $getSpecific);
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

    function cancel(int $id){
        return $this->service->cancel($id);
    }

    function sendEmail(int $id){
        return $this->service->sendEmail($id);
    }
}
