<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\TnsThirdTypeColumnServiceImplement;

class TnsThirdTypeColumnController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, TnsThirdTypeColumnServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $ids, string $displayAll, int $getSpecific) {
        return $this->service->list($ids, $displayAll, $getSpecific);
    }
}
