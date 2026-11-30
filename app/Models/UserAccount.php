<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAccount extends Model
{
    protected $table = 'user_accounts';
    protected $fillable = [
        'employee_id',
        'username',
        'email',
        'password_hash',
        'role',
        'is_active',
        'created_at',
        'updated_at'
    ];

    protected $hidden = [
        'password_hash',
    ];
}