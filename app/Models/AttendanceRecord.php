<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $employee_id
 * @property string $date
 * @property string|null $check_in
 * @property string|null $check_out
 * @property string $status
 * @property float|null $hours_worked
 * @property float|null $overtime_hours
 * @property int|null $late_minutes
 * @property string|null $notes
 */
class AttendanceRecord extends Model
{
    protected $table = 'attendance_records';
    public $timestamps = false;

    protected $fillable = [
        'employee_id',
        'date',
        'check_in',
        'check_out',
        'status',
        'hours_worked',
        'overtime_hours',
        'late_minutes',
        'notes',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}