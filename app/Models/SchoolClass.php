<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $grade
 * @property string $section
 * @property string $name
 * @property string|null $profile
 * @property int|null $class_teacher_id
 */
class SchoolClass extends Model
{
    protected $table = 'school_classes';

    protected $fillable = [
        'grade',
        'section',
        'name',
        'profile',
        'class_teacher_id',
    ];

    public function classTeacher()
    {
        return $this->belongsTo(Employee::class, 'class_teacher_id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class, 'school_class_id');
    }
}