<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermissionsGroup extends Model
{
    public $table = "permissions_groups";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'route_name',
        'route_path',
        'caption',
        'order_number'
    ];
}
