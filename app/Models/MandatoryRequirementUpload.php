<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MandatoryRequirementUpload extends Model
{
    protected $table = 'mandatory_requirements_uploads';

    protected $fillable = [
        'mandatory_requirement_id',
        'file_name',
        'file_path',
        'file_type',
    ];

    public $timestamps = false;
}