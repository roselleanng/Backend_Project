<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuarryParcel extends Model
{
    protected $table = 'quarry_parcels';

    protected $fillable = [
        'quarry_id',
        'parcel_no',
        'parcel_key',
        'gis_area_ha',
        'geometry',
    ];

    protected $casts = [
        'geometry' => 'array',
        'gis_area_ha' => 'decimal:4',
    ];
}
