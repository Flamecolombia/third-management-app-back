<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdType extends Model
{
    public $table = "third_types";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'column_name',
        'active'
    ];

    public function thirdChecks()
    {
        return $this->belongsToMany(
            ThirdCheck::class,
            'third_checks_third_types',
            'third_type',
            'third_check'
        )->select([
            'third_checks.id',
            'third_checks.name',
        ]);
    }

    public function auditors()
    {
        return $this->belongsToMany(
            Auditor::class,
            'auditors_third_types',
            'third_type',
            'auditor'
        )->select([
            'auditors.id',
        ]);
    }

    public function tnsThirdTypeColumns()
    {
        return $this->belongsToMany(
            TnsThirdTypeColumn::class,
            'third_types_tns_third_type_columns',
            'third_type',
            'tns_third_type_column'
        );
    }
}
