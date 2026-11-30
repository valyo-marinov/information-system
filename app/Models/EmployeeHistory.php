<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeHistory extends Model
{
    public $timestamps = false;
    protected $fillable = ['employee_id', 'department_id', 'position_id', 'salary', 'changed_at'];
}