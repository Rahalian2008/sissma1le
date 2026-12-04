<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsCourseTeacherReflection extends Model
{
    use HasFactory;

    public const UNDERSTANDING_LABELS = [
        'SANGAT_PAHAM' => 'Sangat Paham',
        'PAHAM' => 'Paham',
        'CUKUP_PAHAM' => 'Cukup Paham',
        'PERLU_PENDALAMAN' => 'Perlu Penjelasan Ulang',
    ];

    protected $fillable = [
        'course_class_id',
        'student_id',
        'teacher_id',
        'reflection_date',
        'schedule_day',
        'schedule_slot',
        'topic_or_meeting',
        'clarity_rating',
        'interaction_rating',
        'mastery_rating',
        'feedback_rating',
        'understanding_level',
        'reflection_text',
        'constructive_suggestion',
        'is_anonymous',
        'teacher_response',
        'responded_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'reflection_date' => 'date',
            'clarity_rating' => 'integer',
            'interaction_rating' => 'integer',
            'mastery_rating' => 'integer',
            'feedback_rating' => 'integer',
            'is_anonymous' => 'boolean',
            'responded_at' => 'datetime',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function averageRating(): float
    {
        return round((
            (int) $this->clarity_rating +
            (int) $this->interaction_rating +
            (int) $this->mastery_rating +
            (int) $this->feedback_rating
        ) / 4, 1);
    }

    public function getUnderstandingLabelAttribute(): string
    {
        return self::UNDERSTANDING_LABELS[$this->understanding_level] ?? 'Paham';
    }

    public function getFormattedReflectionDateAttribute(): string
    {
        return $this->reflection_date
            ? $this->reflection_date->copy()->locale('id')->translatedFormat('l, d F Y')
            : '-';
    }
}
