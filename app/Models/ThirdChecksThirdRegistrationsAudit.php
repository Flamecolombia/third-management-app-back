<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdChecksThirdRegistrationsAudit extends Model
{
    public $table = "third_checks_third_registrations_audit";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'third_check',
        'third_registration',
        'ip',
        'user',
        'created_at',
        'updated_at',
    ];
}
