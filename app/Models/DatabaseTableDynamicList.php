<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatabaseTableDynamicList extends Model
{
    use HasFactory;

    public $table = "database_tables_dynamic_lists";
    
    protected $fillable = [
        'id',
        'database_table',
        'dynamic_list',
        'column',
        'created_at',
        'updated_at'        
    ];
}
