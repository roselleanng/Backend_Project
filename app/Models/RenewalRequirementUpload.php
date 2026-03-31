<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalRequirementUpload extends Model
{
    protected $table = 'renewal_requirement_uploads';

    protected $fillable = [
        'renewal_requirement_id',
        'file_name',
        'file_path',
        'file_type',
    ];

    public $timestamps = false;
}