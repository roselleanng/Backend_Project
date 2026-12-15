<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CsagParcel extends Model
{
    protected $table = 'csag_parcels';

    protected $fillable = [
        'csag_id',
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
