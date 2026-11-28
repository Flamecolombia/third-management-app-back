<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormThirdRegistration extends Model
{
    use HasFactory;

    public $table = "forms_third_registrations";
    
    protected $fillable = [
        'id',
        'form',
        'third_registration',
        'created_at',
        'updated_at'
    ];
}
