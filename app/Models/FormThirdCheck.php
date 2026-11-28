<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormThirdCheck extends Model
{
    use HasFactory;

    public $table = "forms_third_checks";
    
    protected $fillable = [
        'id',
        'form',
        'third_check',
        'created_at',
        'updated_at'
    ];
}
