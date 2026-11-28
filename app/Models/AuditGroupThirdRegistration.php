<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditGroupThirdRegistration extends Model
{
    use HasFactory;

    public $table = "audit_groups_third_registrations";
    
    protected $fillable = [
        'id',
        'audit_group',
        'third_registration',
        'created_at',
        'updated_at'
    ];
}
