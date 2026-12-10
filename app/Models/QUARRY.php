<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QUARRY extends Model
{
    use HasFactory;

    protected $table = 'q_u_a_r_r_y_s';

    protected $primaryKey = 'id'; // Define the primary key column

    protected $fillable = [
        'name',
        'area',
        'province',
        'city_municipality',
        'barangay',
        'sitio',
        'lot_no',
        'survey_no',
        'received',
        'released',
        'status',
        'remarks',
        'attachment',
        'documents',
        'vsheet',
        'created_by',
        'updated_by',
    ];
}
