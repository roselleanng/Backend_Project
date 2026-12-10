<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MiningTenementMap extends Model
{
    protected $table = 'mining_tenement_maps';

    protected $fillable = [
        'month',
        'year',
        'map_file',
        'created_by',
        'updated_by',
    ];
}