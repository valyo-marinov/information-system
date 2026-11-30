<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'first_name',
        'surname',
        'last_name',
        'egn_encrypted',
        'contact',
        'hire_date',
        'department_id',
        'position_id',
        'remaining_leave_days',
        'salary',
        'is_active',
        'termination_date',
    ];
}