<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DynamicList extends Model
{
    use HasFactory;

    public $table = "dynamic_lists";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'database_table',
        'filters',
        'active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
    ];

    public function databaseTables()
    {
        return $this->belongsToMany(
            DatabaseTable::class,
            'database_tables_dynamic_lists',
            'dynamic_list',
            'database_table'
        )->select([
            'database_tables.id',
            'database_tables.table_name as table',
            'database_tables_dynamic_lists.column',
            'database_tables_dynamic_lists.id as filterId',
        ]);
    }
}
