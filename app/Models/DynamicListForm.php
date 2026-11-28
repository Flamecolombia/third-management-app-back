<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DynamicListForm extends Model
{
    use HasFactory;

    public $table = "dynamic_lists_forms";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'dynamic_list',
        'form',
        'element',
        'created_at',
        'updated_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
    ];

    public function filters(): HasMany
    {
        return $this->hasMany(FilterForm::class, 'dynamic_list_form');
    }
}
