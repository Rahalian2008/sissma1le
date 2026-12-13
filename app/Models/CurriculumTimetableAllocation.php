<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumTimetableAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'timetable_id',
        'school_class_id',
        'subject_id',
        'teacher_id',
        'course_class_id',
        'room_id',
        'weekly_jp',
        'block_pattern',
        'max_jp_per_day',
        'preferred_days',
        'blocked_slots',
        'requires_contiguous',
        'priority',
    ];

    protected function casts(): array
    {
        return [
            'weekly_jp' => 'integer',
            'block_pattern' => 'array',
            'max_jp_per_day' => 'integer',
            'preferred_days' => 'array',
            'blocked_slots' => 'array',
            'requires_contiguous' => 'boolean',
            'priority' => 'integer',
        ];
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(CurriculumTimetable::class, 'timetable_id');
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

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CurriculumTimetableEntry::class, 'allocation_id');
    }

    /**
     * Pecah total JP mingguan menjadi pola blok pertemuan optimal (misal 4 JP -> [2, 2], 5 JP -> [3, 2], 3 JP -> [2, 1]).
     *
     * @return array<int, int>
     */
    public function resolvedBlockPattern(): array
    {
        $saved = $this->block_pattern;
        if (is_array($saved) && ! empty($saved)) {
            $cleaned = array_values(array_filter(array_map('intval', $saved), fn (int $n): bool => $n > 0));
            if (! empty($cleaned) && array_sum($cleaned) === (int) $this->weekly_jp) {
                return $cleaned;
            }
        }

        $total = max(1, (int) $this->weekly_jp);
        $maxPerDay = max(1, min($total, (int) ($this->max_jp_per_day ?: 2)));
        $blocks = [];

        while ($total > 0) {
            if ($total === 3 && $maxPerDay >= 2) {
                $blocks[] = $maxPerDay >= 3 ? 3 : 2;
                $total -= ($maxPerDay >= 3 ? 3 : 2);

                continue;
            }
            $chunk = min($total, $maxPerDay);
            $blocks[] = $chunk;
            $total -= $chunk;
        }

        return $blocks;
    }
}
