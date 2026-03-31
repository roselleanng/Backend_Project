<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalMtsrStatus extends Model
{
    protected $table = 'renewal_mtsrstatus';

    protected $fillable = [
        'id_reference',
        'overallstatus',
    ];
}