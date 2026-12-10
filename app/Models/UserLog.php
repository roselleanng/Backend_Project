<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLog extends Model
{
    use HasFactory;
    public $timestamps = false;
    
    protected $fillable = [
        'account_id',
        'username',
        'section',
        'login_at',
        'logout_at',
        'ip_address',
        'user_agent',
        'status',
    ];
}
