<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;

class Accounts extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $table = 'accounts';
    public $timestamps = false;
    
    protected $fillable = [
        'section',
        'username',
        'email',
        'password',
        'status',
        'allowed_sections',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'allowed_sections' => 'array',
    ];
}