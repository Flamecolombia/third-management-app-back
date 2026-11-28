<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportThirdCheck extends Model
{
    use HasFactory;

    public $table = "supports_third_checks";
    
    protected $fillable = [
        'id',
        'support',
        'third_check',
        'created_at',
        'updated_at'
    ];
}
