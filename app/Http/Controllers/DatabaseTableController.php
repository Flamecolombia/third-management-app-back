<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\DatabaseTableServiceImplement;

class DatabaseTableController extends Controller
{
    private $service;

    public function __construct(DatabaseTableServiceImplement $service) {
            $this->service = $service;
    }

    function list(string $databaseTable, int $displayAll, int $getSpecific){
        return $this->service->list($databaseTable, $displayAll, $getSpecific);
    }
}
