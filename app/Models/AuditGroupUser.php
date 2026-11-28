<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditGroupUser extends Model
{
    public $table = "audit_groups_users";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'audit_group',
        'user',
        'created_at',
        'updated_at',
    ];
}
