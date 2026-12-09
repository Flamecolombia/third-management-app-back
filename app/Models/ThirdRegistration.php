<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ThirdRegistration extends Model
{
    use HasFactory, HasUuids;

    public $table = "third_registrations";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'nit',
        'email',
        'status',
        'user',
        'third',
        'code',
        'created_at',
        'updated_at',
    ];
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
    ];

    public function uniqueIds(): array
    {
        return ['code'];
    }

    public function supports()
    {
        return $this->belongsToMany(
            Support::class,
            'supports_third_registrations',
            'third_registration',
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
            'forms_third_registrations',
            'third_registration',
            'form'
        )->select([
            'forms.id',
            'forms.name',
            'forms.structure',
        ]);
    }

    public function auditGroups()
    {
        return $this->belongsToMany(
            AuditGroup::class,
            'audit_groups_third_registrations',
            'third_registration',
            'audit_group'
        )->select([
            'audit_groups.id',
            'audit_groups.name',
        ]);
    }

    public function thirdTypes()
    {
        return $this->belongsToMany(
            ThirdType::class,
            'third_types_third_registrations',
            'third_registration',
            'third_type'
        )->select([
            'third_types.id',
            'third_types.name',
        ]);
    }
    
    public function thirdChecks()
    {
        return $this->belongsToMany(
            ThirdCheck::class,
            'third_checks_third_registrations',
            'third_registration',
            'third_check'
        )->select([
            'third_checks.id',
            'third_checks.name',
        ]);
    }

    public function thirdCheckCheckeds()
    {
        return $this->belongsToMany(
            ThirdCheck::class,
            'third_checks_third_registrations_checkeds',
            'third_registration',
            'third_check'
        )->select([
            'third_checks.id',
            'third_checks.name',
        ]);
    }
}
