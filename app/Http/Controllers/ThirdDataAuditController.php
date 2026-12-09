<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\ThirdDataAuditServiceImplement;
use Illuminate\Support\Facades\Log;

class ThirdDataAuditController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, ThirdDataAuditServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function list(string $getAllStatus){
        return $this->service->list($getAllStatus);
    }
}
