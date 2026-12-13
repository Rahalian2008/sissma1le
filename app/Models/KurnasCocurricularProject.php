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

    /**
     * Label predikat resmi Kokurikuler e-Rapor SMA v2025.1 (1 = Berkembang, 2 = Cakap, 3 = Mahir).
     *
     * @var array<string, string>
     */
    public const COCURRICULAR_2025_PREDICATES = [
        'Berkembang' => 'Berkembang',
        'Cakap' => 'Cakap',
        'Mahir' => 'Mahir',
    ];

    public static function normalizePredicate(?string $raw, bool $is2025 = true): string
    {
        $val = trim((string) $raw);
        $lower = strtolower($val);

        if ($is2025) {
            return match ($lower) {
                '3', 'mahir', 'sab', 'sangat berkembang' => 'Mahir',
                '1', 'berkembang', 'mb', 'mulai berkembang', 'sb', 'sedang berkembang' => 'Berkembang',
                '2', 'cakap', 'bsh', 'berkembang sesuai harapan', '' => 'Cakap',
                default => in_array($val, ['Berkembang', 'Cakap', 'Mahir'], true) ? $val : 'Cakap',
            };
        }

        return match ($lower) {
            'mb', 'mulai berkembang', '1' => 'MB',
            'sb', 'sedang berkembang' => 'SB',
            'sab', 'sangat berkembang', '3', 'mahir' => 'SAB',
            default => 'BSH',
        };
    }

    public static function predicateLabel(?string $code, bool $is2025 = true): string
    {
        $norm = self::normalizePredicate($code, $is2025);

        return $is2025
            ? (self::COCURRICULAR_2025_PREDICATES[$norm] ?? $norm)
            : (self::PREDICATE_LABELS[$norm] ?? $norm);
    }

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
