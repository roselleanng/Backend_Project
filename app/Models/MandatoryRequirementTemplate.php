<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MandatoryRequirementTemplate extends Model
{
    protected $fillable = [
        'application_type',
        'requirement_no',
        'requirement_text',
        'row_type',
    ];
}