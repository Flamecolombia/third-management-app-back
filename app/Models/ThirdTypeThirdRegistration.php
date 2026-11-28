<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThirdTypeThirdRegistration extends Model
{
    use HasFactory;

    public $table = "third_types_third_registrations";
    
    protected $fillable = [
        'id',
        'third_type',
        'third_registration',
        'created_at',
        'updated_at'
    ];
}
