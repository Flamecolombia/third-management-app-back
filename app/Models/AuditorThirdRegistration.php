<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditorThirdRegistration extends Model
{
    public $table = "auditors_third_registrations";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'auditor',
        'third_registration',
        'approved',
        'approval_date',
        'created_at',
        'updated_at',
    ];
}
