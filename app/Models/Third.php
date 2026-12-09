<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Third extends Model
{
    public $table = "thirds";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'nit',
        'name',
        'tns_id',
        'active',
        'created_at',
        'updated_at',
    ];
}
