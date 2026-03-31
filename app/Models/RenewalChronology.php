<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalChronology extends Model
{
    protected $table = 'renewal_chronologies';

    protected $fillable = [
        'id_reference',
        'chronology_date',
        'sort_order',
        'chronology_remarks',
    ];
}