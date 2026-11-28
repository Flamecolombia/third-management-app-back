<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdTypeTnsThirdTypeColumn extends Model
{
    public $table = "third_types_tns_third_type_columns";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'third_type',
        'tns_third_type_column',
        'created_at',
        'updated_at'
    ];
}
