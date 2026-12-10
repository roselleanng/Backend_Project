<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class monitoringPCMRB extends Model
{
    use HasFactory;

    protected $table = 'monitoring_pcmrb';

    protected $primaryKey = 'ID'; // Define the primary key column

    protected $fillable = [
        'month',
        'meetings_conducted',
        'province_huc',
        'meeting_date',
        'MOVpdf',
        'created_by',
        'updated_by'
    ];

}
