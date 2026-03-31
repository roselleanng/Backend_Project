<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RenewalSignatures extends Model
{
    protected $table = 'renewal_signatures';

    protected $fillable = [
        'id_reference',
        'signature_type',
        'name',
        'designation',
    ];
}