<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $first_name
 * @property string|null $surname
 * @property string $last_name
 * @property string $egn_encrypted
 * @property string|null $contact
 * @property string $hire_date
 * @property int|null $department_id
 * @property int|null $school_class_id
 * @property int|null $position_id
 * @property int $remaining_leave_days
 * @property float|null $salary
 * @property int|bool $is_active
 * @property string|null $termination_date
 * @property-read SchoolClass|null $schoolClass
 */
class Employee extends Model
{
    protected $table = 'employees';
    public $timestamps = false;

    protected $fillable = [
        'first_name',
        'surname',
        'last_name',
        'egn_encrypted',
        'contact',
        'hire_date',
        'department_id',
        'school_class_id',
        'position_id',
        'remaining_leave_days',
        'salary',
        'is_active',
        'termination_date',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }
}