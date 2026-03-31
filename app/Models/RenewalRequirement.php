<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalRequirement extends Model
{
    protected $table = 'renewal_requirements';

    protected $fillable = [
        'id_reference',
        'type',
        'requirement_no',
        'requirement_text',
        'remarks',
        'recommendation',
    ];


    public function uploads()
    {
        return $this->hasMany(RenewalRequirementUpload::class, 'renewal_requirement_id');
    }
}