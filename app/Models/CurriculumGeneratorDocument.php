<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurriculumGeneratorDocument extends Model
{
    use HasFactory;

    public const CATEGORY_PERANGKAT_AJAR = 'perangkat_ajar';

    public const CATEGORY_ASESMEN = 'asesmen';

    public const CATEGORY_KOKURIKULER = 'kokurikuler';

    /** @var array<string, string> */
    public const DOC_TYPE_LABELS = [
        'cover' => 'Cover Administrasi',
        'analisis_cp_tp' => 'Analisis CP & TP (Dokumen Kementerian)',
        'prota' => 'Program Tahunan (Prota)',
        'promes' => 'Program Semester (Promes)',
        'atp' => 'Alur Tujuan Pembelajaran (ATP)',
        'modul_ajar' => 'Modul Ajar / RPM Deep Learning',
        'bahan_ajar' => 'Bahan Ajar',
        'lkpd' => 'Lembar Kerja Peserta Didik (LKPD)',
        'program_asesmen' => 'Program Asesmen',
        'kktp' => 'KKTP (Kriteria Ketercapaian)',
        'bank_soal' => 'Bank Soal, Kisi-Kisi & Kartu Soal',
        'kisi_kisi' => 'Kisi-Kisi Penulisan Soal',
        'kartu_soal' => 'Kartu Soal Penilaian',
        'kokurikuler' => 'Dokumen Kegiatan Kokurikuler',
    ];

    /** @var array<int, string> */
    public const AUTO_DERIVATIVE_TYPES = [
        'prota',
        'promes',
        'atp',
        'modul_ajar',
        'bahan_ajar',
        'kktp',
    ];

    /** @var array<string, string> */
    public const CATEGORY_BY_DOC_TYPE = [
        'cover' => self::CATEGORY_PERANGKAT_AJAR,
        'analisis_cp_tp' => self::CATEGORY_PERANGKAT_AJAR,
        'prota' => self::CATEGORY_PERANGKAT_AJAR,
        'promes' => self::CATEGORY_PERANGKAT_AJAR,
        'atp' => self::CATEGORY_PERANGKAT_AJAR,
        'modul_ajar' => self::CATEGORY_PERANGKAT_AJAR,
        'bahan_ajar' => self::CATEGORY_PERANGKAT_AJAR,
        'lkpd' => self::CATEGORY_PERANGKAT_AJAR,
        'program_asesmen' => self::CATEGORY_ASESMEN,
        'kktp' => self::CATEGORY_ASESMEN,
        'bank_soal' => self::CATEGORY_ASESMEN,
        'kisi_kisi' => self::CATEGORY_ASESMEN,
        'kartu_soal' => self::CATEGORY_ASESMEN,
        'kokurikuler' => self::CATEGORY_KOKURIKULER,
    ];

    /** @var array<int, string> */
    public const CASCADE_CHAIN_ORDER = [
        'analisis_cp_tp',
        'prota',
        'promes',
        'atp',
        'modul_ajar',
        'bahan_ajar',
        'lkpd',
        'program_asesmen',
        'kktp',
        'bank_soal',
    ];

    /** @var array<string> */
    public const COVER_TITLES = [
        'PERANGKAT PEMBELAJARAN',
        'BUKU KERJA GURU 1',
        'BUKU KERJA GURU 2',
        'BUKU KERJA GURU 3',
        'BUKU KERJA GURU 4',
        'MODUL AJAR',
        'JURNAL MENGAJAR GURU',
        'PROGRAM EVALUASI DAN PENILAIAN',
        'BUKU INDUK SISWA',
        'PORTOFOLIO PRESTASI',
    ];

    /** @var array<string> */
    public const LEARNING_MODELS = [
        'CTL + Deep Learning',
        'PBL + Deep Learning',
        'PjBL + Deep Learning',
        'Discovery Learning',
        'Inquiry Learning',
    ];

    /** @var array<string> */
    public const GRADUATE_DIMENSIONS = [
        'Keimanan & Akhlak Mulia',
        'Kewargaan',
        'Penalaran Kritis',
        'Kreativitas',
        'Kolaborasi',
        'Kemandirian',
        'Kesehatan',
        'Komunikasi',
    ];

    /** @var array<string, string> */
    public const QUESTION_TYPES = [
        'Pilihan Ganda' => 'Pilihan Ganda',
        'Benar/Salah' => 'Benar / Salah',
        'Menjodohkan' => 'Menjodohkan',
        'Isian Singkat' => 'Isian Singkat',
        'Isian Kompleks' => 'Isian Kompleks',
        'Pilihan Ganda Kompleks' => 'Pilihan Ganda Kompleks (Pilihan > 1)',
        'Uraian / Essay' => 'Uraian / Essay',
    ];

    /** @var array<string> */
    public const BLOOM_LEVELS = [
        'C1 - Mengingat',
        'C2 - Memahami',
        'C3 - Menerapkan',
        'C4 - Menganalisis',
        'C5 - Mengevaluasi',
        'C6 - Mencipta',
        'Campuran (LOTS, MOTS, HOTS)',
    ];

    /** @var array<string> */
    public const QUESTION_CHARACTERS = [
        'HOTS',
        'MOTS',
        'LOTS',
        'Campuran',
    ];

    /** @var array<string, string> */
    public const KOKURIKULER_MODELS = [
        'Gerakan 7KAIH' => 'Gerakan 7 Kebiasaan Anak Indonesia Hebat (7KAIH)',
        'Kolaborasi Lintas Ilmu' => 'Kolaborasi Lintas Ilmu / Lintas Mapel',
        'Integrasi Ekstrakurikuler' => 'Integrasi Kegiatan Ekstrakurikuler Sekolah',
        'Pembiasaan Ibadah & Tahfidz' => 'Pembiasaan Ibadah, Dhuha, Dzuhur & Tahfidz Juz 30',
        'Projek Rapor Kurnas' => 'Selaras Tema & Dimensi Kokurikuler Rapor Kurnas',
        'Cara Lainnya' => 'Cara / Model Lainnya (Isi Manual)',
    ];

    protected $fillable = [
        'category',
        'doc_type',
        'title',
        'user_id',
        'teacher_id',
        'subject_id',
        'school_class_id',
        'academic_year_id',
        'semester',
        'jenjang',
        'grade',
        'fase',
        'subject_name',
        'input_payload',
        'output_payload',
        'used_fallback',
        'provider_model',
    ];

    protected function casts(): array
    {
        return [
            'input_payload' => 'array',
            'output_payload' => 'array',
            'used_fallback' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function docTypeLabel(): string
    {
        return self::DOC_TYPE_LABELS[$this->doc_type] ?? strtoupper($this->doc_type);
    }
}
