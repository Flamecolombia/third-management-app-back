<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdCheckAuditor extends Model
{
    public $table = 'third_checks_auditors';

    protected $fillable = [
        'id',
        'third_check',
        'auditor',
        'created_at',
        'updated_at',
    ];
}
