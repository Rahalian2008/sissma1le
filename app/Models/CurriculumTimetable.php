<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumTimetable extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'academic_year_id',
        'semester',
        'preset_key',
        'status',
        'is_active',
        'notes',
        'generation_summary',
        'last_generated_at',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'generation_summary' => 'array',
            'last_generated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(CurriculumTimetablePeriod::class, 'timetable_id')
            ->orderBy('sort_order');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CurriculumTimetableAllocation::class, 'timetable_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(CurriculumTimetableEntry::class, 'timetable_id');
    }

    /**
     * Ambil jadwal pembelajaran aktif yang dipublikasikan (Single Source of Truth untuk LMS & Bel Sekolah).
     */
    public static function activePublished(): ?self
    {
        return self::query()
            ->where('is_active', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }
}
