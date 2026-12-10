<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AreaStatusClearance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'case_type',
        'application_no',
        'applicant',
        'location',
        'form_data',
        'status',
        'created_by',
        'last_saved_at',
        'template_version',
    ];

    protected $casts = [
        'form_data' => 'array',
        'last_saved_at' => 'datetime',
    ];
}