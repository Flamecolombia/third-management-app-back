<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditGroup extends Model
{
    public $table = "audit_groups";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'observation',
        'criterion',
        'at_least',
        'active',
        'created_at',
        'updated_at',
    ];

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'audit_groups_users',
            'audit_group',
            'user'
        )->select([
            'users.id',
            'users.name',
            'users.email',
        ]);
    }

    public function forms()
    {
        return $this->belongsToMany(
            Form::class,
            'forms_audit_groups',
            'audit_group',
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
            'supports_audit_groups',
            'audit_group',
            'support'
        )->select([
            'supports.id',
            'supports.name',
        ]);
    }
}
