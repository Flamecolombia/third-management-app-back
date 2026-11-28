<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportThirdType extends Model
{
    use HasFactory;

    public $table = "supports_third_types";
    
    protected $fillable = [
        'id',
        'support',
        'third_type',
        'created_at',
        'updated_at'
    ];
}
