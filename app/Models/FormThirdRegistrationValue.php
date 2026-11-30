<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormThirdRegistrationValue extends Model
{
    use HasFactory;

    public $table = "forms_third_registrations_values";
    
    protected $fillable = [
        'id',
        'form',
        'third_registration',
        'data',
        'created_at',
        'updated_at'
    ];
}
