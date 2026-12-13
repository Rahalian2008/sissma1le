<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumTimetablePeriod extends Model
{
    use HasFactory;

    public const DAYS_ORDER = [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
    ];

    public const SLOT_TYPE_LABELS = [
        'lesson' => 'Jam Pelajaran (KBM)',
        'ceremony' => 'Upacara Bendera',
        'habit' => 'Pembiasaan / Literasi / Dhuha',
        'break' => 'Istirahat',
        'ishoma' => 'Ishoma Dzuhur',
        'friday_prayer' => 'Shalat Jumat',
        'extracurricular' => 'Ekstrakurikuler',
        'blocked' => 'Waktu Terblokir / Non-KBM',
    ];

    protected $fillable = [
        'timetable_id',
        'day',
        'period_number',
        'sort_order',
        'slot_type',
        'label',
        'start_time',
        'end_time',
        'is_kbm_slot',
        'bell_title',
        'sound_type',
        'voice_text',
        'surah_numbers',
        'anthem_ids',
        'bell_duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'sort_order' => 'integer',
            'is_kbm_slot' => 'boolean',
            'surah_numbers' => 'array',
            'anthem_ids' => 'array',
            'bell_duration_seconds' => 'integer',
        ];
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(CurriculumTimetable::class, 'timetable_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CurriculumTimetableEntry::class, 'period_id');
    }

    public function getDurationMinutesAttribute(): int
    {
        $start = $this->timeToMinutes($this->start_time);
        $end = $this->timeToMinutes($this->end_time);

        return max(0, $end - $start);
    }

    protected function timeToMinutes(string $hhmm): int
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})$/', trim($hhmm), $m)) {
            return 0;
        }

        return ((int) $m[1] * 60) + (int) $m[2];
    }
}
