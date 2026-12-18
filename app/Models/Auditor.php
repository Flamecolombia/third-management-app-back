<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Auditor extends Model
{
    public $table = "auditors";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'user',
        'observation',
        'active',
        'created_at',
        'updated_at',
    ];

    public function forms()
    {
        return $this->belongsToMany(
            Form::class,
            'forms_auditors',
            'auditor',
            'form'
        )->select([
            'forms.id',
            'forms.name',
        ]);
    }

    public function supports()
    {
        return $this->belongsToMany(
            Support::class,
            'supports_auditors',
            'auditor',
            'support'
        )->select([
            'supports.id',
            'supports.name',
        ]);
    }

    public function thirdChecks()
    {
        return $this->belongsToMany(
            ThirdCheck::class,
            'third_checks_auditors',
            'auditor',
            'third_check'
        )->select([
            'third_checks.id',
            'third_checks.name',
        ]);
    }
}
