<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditorThirdType extends Model
{
    public $table = "auditors_third_types";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'auditor',
        'third_type',
        'created_at',
        'updated_at',
    ];
}
