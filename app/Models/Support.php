<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Support extends Model
{
    use HasFactory;

    public $table = "supports";
    
    protected $fillable = [
        'id',
        'code',
        'name',
        'allowed_extensions',
        'max_size',
        'template',
        'observation',
        'has_issue_date',
        'has_expiration_date',
        'active',
        'created_at',
        'updated_at'        
    ];

    protected $casts = [
        'allowed_extensions' => 'array',
        'allowedExtensions' => 'array',
    ];

    protected $hidden = [
        'pivot'
    ];
}
