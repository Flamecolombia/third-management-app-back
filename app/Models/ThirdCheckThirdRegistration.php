<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThirdCheckThirdRegistration extends Model
{
    use HasFactory;

    public $table = "third_checks_third_registrations";
    
    protected $fillable = [
        'id',
        'third_check',
        'third_registration',
        'created_at',
        'updated_at'
    ];
}
