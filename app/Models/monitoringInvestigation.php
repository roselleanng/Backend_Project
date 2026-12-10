<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonitoringInvestigation extends Model
{
    use HasFactory;

    protected $table = 'monitoring_investigation';

    protected $primaryKey = 'ID'; // Define the primary key column

    protected $fillable = [
        'month',
        'text_field',
        'complainant',
        'complaint_received',
        'province',
        'city_municipality',
        'barangay',
        'sitio',
        'date_acted',
        'report_date',
        'transmittal_date',
        'released_date',
        'mmd_personnel',
        'remarks',
        'HistoricalData',
        'MOVpdf',
        'coordinates',
        'created_by',
        'updated_by'
    ];

    public function history()
    {
        return $this->hasMany(HistoricalData::class);
    }
}