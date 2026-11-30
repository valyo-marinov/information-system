<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $reviewer_id
 * @property string $review_date
 * @property int|null $rating
 * @property string|null $feedback
 * @property-read Employee|null $reviewer
 */
class PerformanceReview extends Model
{
    protected $table = 'performance_reviews';
    public $timestamps = false;

    protected $fillable = [
        'employee_id',
        'reviewer_id',
        'review_date',
        'rating',
        'feedback',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(Employee::class, 'reviewer_id');
    }
}