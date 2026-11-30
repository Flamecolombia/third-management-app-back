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

    function getData(string $nit, string $code){
        return $this->service->getData($nit, $code);
    }
}
