<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewerAccessRequest extends Model
{
    protected $table = 'viewer_access_requests';

    protected $fillable = [
        'viewer_account_id',
        'section',
        'requested_data',
        'application_type',
        'applicant_name',
        'reason',
        'status',
        'approved_by',
        'approved_by_section',
        'approved_at',
        'expires_at',
    ];
}