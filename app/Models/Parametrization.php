<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametrization extends Model
{
    public $table = "parametrizations";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'type',
        'string_value',
        'json_value',
        'observations',
        'last_user_update'
    ];
}
