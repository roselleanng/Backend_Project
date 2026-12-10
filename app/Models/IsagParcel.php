<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IsagParcel extends Model
{
    protected $table = 'isag_parcels';

    protected $fillable = [
        'isag_id',
        'parcel_no',
        'parcel_key',
        'gis_area_ha',
        'geometry',
    ];

    protected $casts = [
        'isag_id' => 'integer',
        'parcel_no' => 'integer',
        'gis_area_ha' => 'decimal:4',
        'geometry' => 'array',
    ];
}