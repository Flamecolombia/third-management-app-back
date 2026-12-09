<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportThirdRegistrationValue extends Model
{
    use HasFactory;

    public $table = "supports_third_registrations_values";
    
    protected $fillable = [
        'id',
        'support',
        'third_registration',
        'file',
        'expiration_date',
        'issue_date',
        'created_at',
        'updated_at'
    ];
}
