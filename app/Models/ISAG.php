<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ISAG extends Model
{
    use HasFactory;

    protected $table = 'i_s_a_g_s';

    protected $primaryKey = 'id'; // Define the primary key column

    protected $fillable = [
        'name',
        'area',
        'province',
        'city_municipality',
        'barangay',
        'sitio',
        'river',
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
