<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TnsThirdTypeColumn extends Model
{
    public $table = "tns_third_type_columns";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'column',
        'active'
    ];
}
