<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chronology extends Model
{
    protected $table = 'chronologies';

    protected $fillable = [
        'id_reference',
        'chronology_date',
        'sort_order',
        'chronology_remarks',
    ];
}