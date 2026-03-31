<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Signatures extends Model
{
    protected $table = 'signatures';

    protected $fillable = [
        'id_reference',
        'signature_type',
        'name',
        'designation',
    ];
}