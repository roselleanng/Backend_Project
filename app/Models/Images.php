<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Images extends Model
{
    use HasFactory;
    protected $table = 'images';

    protected $fillable = [
        'id_reference',
        'img1',
        'img2',
        'img3',
        'img4',
        'img5',
    ];

    public $timestamps = false;
}
