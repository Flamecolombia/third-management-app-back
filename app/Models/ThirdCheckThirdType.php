<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThirdCheckThirdType extends Model
{
    use HasFactory;

    public $table = "third_checks_third_types";
    
    protected $fillable = [
        'id',
        'third_check',
        'third_type',
        'created_at',
        'updated_at'
    ];
}
