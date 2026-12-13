<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CourseClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_id',
        'teacher_id',
        'class_id',
        'academic_year_id',
        'source_timetable_id',
        'day_of_week',
        'start_time',
        'end_time',
        'schedules',
        'weight_material',
        'weight_assignment',
        'weight_quiz',
        'weight_attendance',
        'description',
        'kktp',
        'is_active',
        'is_security_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_security_enabled' => 'boolean',
            'kktp' => 'integer',
            'schedules' => 'array',
            'weight_material' => 'float',
            'weight_assignment' => 'float',
            'weight_quiz' => 'float',
            'weight_attendance' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CourseClass $courseClass) {
            if (empty($courseClass->teacher_id)) {
                $fallbackTeacher = Teacher::where('is_active', true)->first() ?: Teacher::first();
                if ($fallbackTeacher) {
                    $courseClass->teacher_id = $fallbackTeacher->id;
                }
            }
        });

        static::saving(function (CourseClass $courseClass) {
            if (! Schema::hasColumn('course_classes', 'is_security_enabled')) {
                Schema::table('course_classes', function (Blueprint $table) {
                    $table->boolean('is_security_enabled')->default(true)->after('is_active');
                });
            }
            if (! Schema::hasColumn('course_classes', 'kktp')) {
                Schema::table('course_classes', function (Blueprint $table) {
                    $table->unsignedInteger('kktp')->nullable()->after('description');
                });
            }
        });
    }

    /**
     * Cek apakah proteksi keamanan anti-curang (kunci tab & blokir otomatis) aktif pada kelas ini
     */
    public function isSecurityEnabled(): bool
    {
        if (! array_key_exists('is_security_enabled', $this->attributes)) {
            return true;
        }

        return $this->attributes['is_security_enabled'] !== false && $this->attributes['is_security_enabled'] !== 0 && $this->attributes['is_security_enabled'] !== '0';
    }

    /**
     * Dapatkan nilai Kriteria Ketercapaian Tujuan Pembelajaran (KKTP) efektif
     */
    public function getEffectiveKktp(): int
    {
        return (int) ($this->kktp ?? $this->subject?->kkm ?? 75);
    }

    public function getWeightMaterial(): float
    {
        return (float) ($this->weight_material ?? 20.0);
    }

    public function getWeightAssignment(): float
    {
        return (float) ($this->weight_assignment ?? 30.0);
    }

    public function getWeightQuiz(): float
    {
        return (float) ($this->weight_quiz ?? 30.0);
    }

    public function getWeightAttendance(): float
    {
        return (float) ($this->weight_attendance ?? 20.0);
    }

    /**
     * Mengambil daftar slot jadwal hari dan jam untuk kelas mapel ini.
     *
     * @return array<int, array{day: string, start_time: string, end_time: string}>
     */
    public function getSchedulesList(): array
    {
        if (! empty($this->schedules) && is_array($this->schedules)) {
            return $this->schedules;
        }

        $days = array_filter(array_map('trim', explode(',', (string) ($this->day_of_week ?? ''))));
        if (empty($days)) {
            return [
                [
                    'day' => 'Senin',
                    'start_time' => $this->start_time ?: '07:30',
                    'end_time' => $this->end_time ?: '09:00',
                ],
            ];
        }

        return array_values(array_map(function ($d) {
            return [
                'day' => $d,
                'start_time' => $this->start_time ?: '07:30',
                'end_time' => $this->end_time ?: '09:00',
            ];
        }, $days));
    }

    /**
     * Format string jadwal untuk tampilan UI
     */
    public function getScheduleTextAttribute(): string
    {
        $list = $this->getSchedulesList();
        if (empty($list)) {
            return ($this->day_of_week ?: 'Senin').' ('.($this->start_time ?: '07:30').' - '.($this->end_time ?: '09:00').' WIB)';
        }

        $parts = [];
        foreach ($list as $s) {
            $day = $s['day'] ?? '-';
            $start = $s['start_time'] ?? '-';
            $end = $s['end_time'] ?? '-';
            $parts[] = "{$day} ({$start} - {$end} WIB)";
        }

        return implode(', ', $parts);
    }

    /**
     * Normalisasi format jam jadwal (misal "7:30", "07.30", "07:30:00") menjadi "HH:MM".
     */
    public function normalizeScheduleTime(?string $time): ?string
    {
        $raw = trim((string) $time);
        if ($raw === '' || ! preg_match('/^(\d{1,2})[:.](\d{2})(?:[:.]\d{2})?$/', $raw, $matches)) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    /**
     * Cek apakah guru mapel sudah menetapkan jadwal hari & jam secara eksplisit di LMS.
     */
    public function hasExplicitSchedule(): bool
    {
        if (! empty($this->schedules) && is_array($this->schedules)) {
            foreach ($this->schedules as $slot) {
                $day = trim((string) ($slot['day'] ?? ''));
                $start = $this->normalizeScheduleTime($slot['start_time'] ?? null);
                $end = $this->normalizeScheduleTime($slot['end_time'] ?? null);
                if ($day !== '' && $start !== null && $end !== null && $start <= $end) {
                    return true;
                }
            }
        }

        $hasDays = ! empty(array_filter(array_map('trim', explode(',', (string) ($this->day_of_week ?? '')))));
        $start = $this->normalizeScheduleTime($this->start_time);
        $end = $this->normalizeScheduleTime($this->end_time);

        return $hasDays && $start !== null && $end !== null && $start <= $end;
    }

    /**
     * Mengambil daftar slot jadwal ter-normalisasi (opsional mewajibkan jadwal eksplisit).
     *
     * @return array<int, array{day: string, day_key: string, start_time: string, end_time: string}>
     */
    public function getNormalizedSchedulesList(bool $requireExplicitSchedule = false): array
    {
        if ($requireExplicitSchedule && ! $this->hasExplicitSchedule()) {
            return [];
        }

        $normalized = [];
        foreach ($this->getSchedulesList() as $slot) {
            $day = trim((string) ($slot['day'] ?? ''));
            $start = $this->normalizeScheduleTime($slot['start_time'] ?? null);
            $end = $this->normalizeScheduleTime($slot['end_time'] ?? null);

            if ($day === '' || $start === null || $end === null || $start > $end) {
                continue;
            }

            $normalized[] = [
                'day' => $day,
                'day_key' => str_replace(["'", '’', '`', ' '], '', strtolower($day)),
                'start_time' => $start,
                'end_time' => $end,
            ];
        }

        return $normalized;
    }

    /**
     * Dapatkan slot jadwal aktif pada waktu tertentu (default waktu WIB sekarang), atau null jika di luar jam.
     *
     * @return array{day: string, start_time: string, end_time: string, label: string}|null
     */
    public function getActiveScheduleSlot(?Carbon $at = null, bool $requireExplicitSchedule = false): ?array
    {
        $now = ($at ? $at->copy() : Carbon::now('Asia/Jakarta'))->timezone('Asia/Jakarta');
        $indonesianDays = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
        $currentDayKey = $indonesianDays[$now->dayOfWeek];
        $currentTime = $now->format('H:i');

        foreach ($this->getNormalizedSchedulesList($requireExplicitSchedule) as $slot) {
            if ($slot['day_key'] === $currentDayKey && $currentTime >= $slot['start_time'] && $currentTime <= $slot['end_time']) {
                return [
                    'day' => $slot['day'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'label' => "{$slot['start_time']} - {$slot['end_time']} WIB",
                ];
            }
        }

        return null;
    }

    /**
     * Periksa apakah mata pelajaran ini sedang aktif dan boleh dikerjakan oleh siswa
     * berdasarkan hari dan jam saat ini (WIB).
     */
    public function isCurrentlyActiveForStudent(): bool
    {
        return $this->getActiveScheduleSlot() !== null;
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function sourceTimetable(): BelongsTo
    {
        return $this->belongsTo(CurriculumTimetable::class, 'source_timetable_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LmsMaterial::class)->orderByDesc('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LmsAssignment::class)->orderByDesc('due_date');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(LmsQuiz::class)->orderByDesc('id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(LmsSubjectAttendance::class)->orderByDesc('meeting_date');
    }

    public function securityBlocks(): HasMany
    {
        return $this->hasMany(LmsStudentSecurityBlock::class)->orderByDesc('blocked_at');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(LmsDiscussion::class)->whereNull('parent_id')->orderByDesc('is_pinned')->orderByDesc('created_at');
    }

    public function zoomMeetings(): HasMany
    {
        return $this->hasMany(LmsZoomMeeting::class)->orderByDesc('start_time');
    }

    public function teacherReflections(): HasMany
    {
        return $this->hasMany(LmsCourseTeacherReflection::class)->orderByDesc('reflection_date')->orderByDesc('id');
    }

    /**
     * Hitung progres penyelesaian materi & tugas untuk siswa tertentu
     *
     * @return array{materials_count: int, materials_read: int, assignments_count: int, assignments_submitted: int, percentage: float}
     */
    public function progressForStudent(int $studentId): array
    {
        $materialsCount = $this->materials()->where('is_published', true)->count();
        $materialsRead = LmsMaterialRead::whereIn('material_id', $this->materials()->where('is_published', true)->pluck('id'))
            ->where('student_id', $studentId)
            ->count();

        $assignmentsCount = $this->assignments()->where('is_published', true)->count();
        $assignmentsSubmitted = LmsAssignmentSubmission::whereIn('assignment_id', $this->assignments()->where('is_published', true)->pluck('id'))
            ->where('student_id', $studentId)
            ->count();

        $totalItems = $materialsCount + $assignmentsCount;
        $completedItems = $materialsRead + $assignmentsSubmitted;

        $percentage = $totalItems > 0 ? round(($completedItems / $totalItems) * 100, 1) : 0;

        return [
            'materials_count' => $materialsCount,
            'materials_read' => $materialsRead,
            'assignments_count' => $assignmentsCount,
            'assignments_submitted' => $assignmentsSubmitted,
            'percentage' => $percentage,
        ];
    }
}
