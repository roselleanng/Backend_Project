<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MandatoryRequirement extends Model
{
    protected $table = 'mandatory_requirements';

    protected $fillable = [
        'id_reference',
        'requirement_no',
        'requirement_text',
        'row_type',
        'remarks',
        'recommendation',
    ];

    public function uploads()
    {
        return $this->hasMany(MandatoryRequirementUpload::class, 'mandatory_requirement_id');
    }
}