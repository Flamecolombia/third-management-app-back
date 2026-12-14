<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatabaseTable extends Model
{
    use HasFactory;

    public $table = "database_tables";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'table_name',
        'connection',
        'label',
        'value',
        'active_column',
        'active_type',
        'active_true_value',
        'active_false_value',
        'active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
    ];

    protected $casts = [
        'active_true_value' => 'array',
        'activeTrueValue' => 'array',
        'active_false_value' => 'array',
        'activeFalseValue' => 'array',
    ];
}
