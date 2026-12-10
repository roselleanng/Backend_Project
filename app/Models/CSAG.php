<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CSAG extends Model
{
    use HasFactory;

    protected $table = 'c_s_a_g_s';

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

    // Accessors to return empty string instead of null for nullable string fields
    public function getSitioAttribute($value)
    {
        return $value ?? '';
    }

    public function getStatusAttribute($value)
    {
        return $value ?? '';
    }

    public function getRemarksAttribute($value)
    {
        return $value ?? '';
    }
}
