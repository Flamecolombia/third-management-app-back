<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\TnsThirdServiceImplement;

class TnsThirdController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, TnsThirdServiceImplement $service) { 
        $this->request = $request;
        $this->service = $service;
    }

    function list(string $third, int $displayAll, int $getSpecific)
    {
        return $this->service->list($third, $displayAll, $getSpecific);
    }

    function getData(string $tnsThird)
    {
        return $this->service->getData($tnsThird);
    }
}