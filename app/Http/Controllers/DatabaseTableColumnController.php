<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\DatabaseTableColumnServiceImplement;

class DatabaseTableColumnController extends Controller
{
    private $service;

    public function __construct(DatabaseTableColumnServiceImplement $service) {
            $this->service = $service;
    }

    function list(string $databaseTableColumn, int $displayAll, int $getSpecific){
        return $this->service->list($databaseTableColumn, $displayAll, $getSpecific);
    }
}
