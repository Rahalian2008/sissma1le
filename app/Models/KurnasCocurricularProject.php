<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KurnasCocurricularProject extends Model
{
    use HasFactory;

    protected $table = 'kurnas_cocurricular_projects';

    /**
     * 8 Dimensi Profil Lulusan & 25 Subdimensi resmi e-Rapor SMA v2025.1 (PPA 2025).
     *
     * @var array<string, array<int, string>>
     */
    public const GRADUATE_DIMENSIONS_2025 = [
        'Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa' => [
            'Hubungan dengan Tuhan Yang Maha Esa',
            'Hubungan dengan sesama manusia',
            'Hubungan dengan Lingkungan Alam',
        ],
        'Kewargaan' => [
            'Kewargaan Lokal',
            'Kewargaan Nasional',
            'Kewargaan Global',
        ],
        'Penalaran Kritis' => [
            'Penyampaian Argumentasi',
            'Pengambilan Keputusan',
            'Penyelesaian Masalah',
        ],
        'Kreativitas' => [
            'Gagasan baru',
            'Fleksibilitas berpikir',
            'Karya',
        ],
        'Kemandirian' => [
            'Bertanggung Jawab',
            'Kepemimpinan',
            'Pengembangan Diri',
        ],
        'Kolaborasi' => [
            'Peduli',
            'Berbagi',
            'Kerja sama',
        ],
        'Komunikasi' => [
            'Berbicara',
            'Membaca',
            'Menyimak',
            'Menulis',
        ],
        'Kesehatan' => [
            'Hidup bersih dan sehat',
            'Kebugaran, kesehatan fisik, dan kesehatan mental',
            'Kesehatan Lingkungan',
        ],
    ];

    /**
     * Daftar tema Kokurikuler 2025 dan tema P5 klasik.
     *
     * @var array<int, string>
     */
    public const COCURRICULAR_THEMES = [
        'Program Unggulan Keagamaan',
        'Gaya Hidup Berkelanjutan',
        'Kearifan Lokal',
        'Bhinneka Tunggal Ika',
        'Bangunlah Jiwa dan Raganya',
        'Suara Demokrasi',
        'Rekayasa dan Teknologi',
        'Kewirausahaan',
        'Kebekerjaan',
    ];

    /**
     * Label predikat capaian Kokurikuler / P5.
     *
     * @var array<string, string>
     */
    public const PREDICATE_LABELS = [
        'MB' => 'Mulai Berkembang',
        'SB' => 'Sedang Berkembang',
        'BSH' => 'Berkembang Sesuai Harapan',
        'SAB' => 'Sangat Berkembang',
    ];

    protected $fillable = [
        'academic_year_id',
        'semester',
        'grade',
        'fase',
        'group_name',
        'school_class_id',
        'theme',
        'title',
        'description',
        'final_goal',
        'target_dimensions',
        'dimension_subdimensions',
        'coordinator_teacher_id',
    ];

    protected function casts(): array
    {
        return [
            'target_dimensions' => 'array',
            'dimension_subdimensions' => 'array',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'coordinator_teacher_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(KurnasCocurricularScore::class, 'project_id');
    }
}
