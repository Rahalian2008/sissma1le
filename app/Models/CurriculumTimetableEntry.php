<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurriculumTimetableEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'timetable_id',
        'allocation_id',
        'period_id',
        'school_class_id',
        'subject_id',
        'teacher_id',
        'room_id',
        'day',
        'period_number',
        'start_time',
        'end_time',
        'block_group',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'is_locked' => 'boolean',
        ];
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(CurriculumTimetable::class, 'timetable_id');
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(CurriculumTimetableAllocation::class, 'allocation_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(CurriculumTimetablePeriod::class, 'period_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
