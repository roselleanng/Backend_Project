<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonitoringInventory extends Model
{
    use HasFactory;

    protected $table = 'monitoring_inventory';

    protected $primaryKey = 'id'; //primary key

    protected $fillable = [
        'month',
        'province',
        'city_municipality',
        'barangay',
        'sitio',
        'travel_date_from',
        'travel_date_to',
        'report_date',
        'transmittal_date',
        'released_date',
        'mmd_personnel',
        'MOVpdf',
        'created_by',
        'updated_by'
    ];
}