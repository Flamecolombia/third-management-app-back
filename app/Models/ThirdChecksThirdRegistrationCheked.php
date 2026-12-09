<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdChecksThirdRegistrationCheked extends Model
{
    public $table = "third_checks_third_registrations_checkeds";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'third_check',
        'third_registration',
        'created_at',
        'updated_at',
    ];
}
