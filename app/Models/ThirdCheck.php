<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ThirdCheck extends Model
{
    use HasFactory;

    public $table = "third_checks";
    
    protected $fillable = [
        'id',
        'name',
        'version',
        'caption',
        'document',
        'active',
        'created_at',
        'updated_at'        
    ];

    public function supports()
    {
        return $this->belongsToMany(
            Support::class,
            'supports_third_checks',
            'third_check',
            'support'
        )->select([
            'supports.id',
            'supports.name',
        ]);
    }

    public function forms()
    {
        return $this->belongsToMany(
            Form::class,
            'forms_third_checks',
            'third_check',
            'form'
        )->select([
            'forms.id',
            'forms.name',
        ]);
    }
}
