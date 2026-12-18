<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdDataAuditReview extends Model
{
    public $table = 'third_data_audit_reviews';

    protected $fillable = [
        'id',
        'third_registration',
        'item_type',
        'item_id',
        'user',
        'decision',
        'observation',
        'created_at',
        'updated_at',
    ];
}
