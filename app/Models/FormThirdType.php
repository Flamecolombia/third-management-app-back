<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormThirdType extends Model
{
    public $table = "forms_third_types";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'form',
        'thirdType',
    ];
}
