<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TnsThird extends Model
{
    public $table = "TERCEROS";
    public $connection;

    public function __construct() {
        $this->connection = config('envvars.tns_connection');
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'NIT',
        'NITTRI',
        'EMAIL',
        'NOMBRE',
    ];
}
