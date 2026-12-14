<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbtExam extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'exam_code',
        'exam_type',
        'subject_id',
        'teacher_id',
        'academic_year_id',
        'duration_minutes',
        'token',
        'require_token',
        'available_rooms',
        'start_time',
        'end_time',
        'randomize_questions',
        'randomize_options',
        'show_result_to_student',
        'enable_security_block',
        'enable_camera',
        'enable_attendance_signature',
        'max_violations',
        'enable_geofence',
        'geofence_latitude',
        'geofence_longitude',
        'geofence_radius',
        'pass_percentage',
        'ai_score_scale',
        'status',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'require_token' => 'boolean',
            'available_rooms' => 'array',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'show_result_to_student' => 'boolean',
            'enable_security_block' => 'boolean',
            'enable_camera' => 'boolean',
            'enable_attendance_signature' => 'boolean',
            'max_violations' => 'integer',
            'enable_geofence' => 'boolean',
            'geofence_latitude' => 'decimal:8',
            'geofence_longitude' => 'decimal:8',
            'geofence_radius' => 'integer',
            'pass_percentage' => 'decimal:2',
            'ai_score_scale' => 'string',
        ];
    }

    /**
     * Ambil rentang skala minimum dan maksimum penilaian AI untuk esai & isian singkat.
     *
     * @return array{min: int, max: int, label: string}
     */
    public function getAiScoreScaleBounds(): array
    {
        $scale = $this->ai_score_scale === '1_100' ? '1_100' : '1_10';

        return $scale === '1_100'
            ? ['min' => 1, 'max' => 100, 'label' => '1 – 100']
            : ['min' => 1, 'max' => 10, 'label' => '1 – 10'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examClasses(): HasMany
    {
        return $this->hasMany(CbtExamClass::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'cbt_exam_classes', 'cbt_exam_id', 'school_class_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(CbtExamQuestion::class)->orderBy('question_number');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CbtSession::class);
    }

    public function isActiveNow(): bool
    {
        if (! in_array($this->status, ['published', 'ongoing'], true)) {
            return false;
        }

        $now = now();
        if ($this->start_time && $now->lt($this->start_time)) {
            return false;
        }

        if ($this->end_time && $now->gt($this->end_time)) {
            return false;
        }

        return true;
    }

    /**
     * Daftar tipe asesmen resmi sesuai aturan terbaru Kemendikdasmen & Kurikulum Nasional.
     *
     * @var array<string, string>
     */
    public const OFFICIAL_EXAM_TYPES = [
        'ASESMEN_FORMATIF' => 'Asesmen Formatif (Lingkup Materi)',
        'STS' => 'Sumatif Tengah Semester (STS)',
        'SAS' => 'Sumatif Akhir Semester (SAS)',
        'SAT' => 'Sumatif Akhir Tahun (SAT)',
        'PSAJ' => 'Penilaian Sumatif Akhir Jenjang (PSAJ)',
        'TKA' => 'Tes Kemampuan Akademik (TKA SMA)',
        'ANBK' => 'Asesmen Nasional (ANBK / AKM)',
        'ASESMEN_AWAL' => 'Asesmen Awal Pembelajaran (Diagnostik)',
    ];

    public function getTypeLabelAttribute(): string
    {
        $code = strtoupper(trim((string) $this->exam_type));

        return match ($code) {
            'ASESMEN_FORMATIF', 'UH' => 'Asesmen Formatif (Lingkup Materi)',
            'STS', 'PTS' => 'Sumatif Tengah Semester (STS)',
            'SAS', 'PAS', 'AAS' => 'Sumatif Akhir Semester (SAS)',
            'SAT', 'PAT' => 'Sumatif Akhir Tahun (SAT)',
            'PSAJ', 'US' => 'Penilaian Sumatif Akhir Jenjang (PSAJ)',
            'TKA' => 'Tes Kemampuan Akademik (TKA SMA)',
            'ANBK' => 'Asesmen Nasional (ANBK / AKM)',
            'ASESMEN_AWAL', 'DIAGNOSTIK' => 'Asesmen Awal Pembelajaran (Diagnostik)',
            default => $this->exam_type ?? 'Asesmen CBT',
        };
    }

    public function getShortTypeCodeAttribute(): string
    {
        $code = strtoupper(trim((string) $this->exam_type));

        return match ($code) {
            'ASESMEN_FORMATIF', 'UH' => 'FORMATIF',
            'STS', 'PTS' => 'STS',
            'SAS', 'PAS', 'AAS' => 'SAS',
            'SAT', 'PAT' => 'SAT',
            'PSAJ', 'US' => 'PSAJ',
            'TKA' => 'TKA SMA',
            'ANBK' => 'ANBK',
            'ASESMEN_AWAL', 'DIAGNOSTIK' => 'ASESMEN AWAL',
            default => $code ?: 'CBT',
        };
    }
}
