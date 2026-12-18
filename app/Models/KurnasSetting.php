<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class KurnasSetting extends Model
{
    use HasFactory;

    protected $table = 'kurnas_settings';

    protected $hidden = [
        'erapor_web_password',
    ];

    protected $fillable = [
        'academic_year_id',
        'semester',
        'semester_ordinal',
        'is_active',
        'is_locked',
        'report_date',
        'mid_term_report_date',
        'report_place',
        'headmaster_name',
        'headmaster_nip',
        'headmaster_signature',
        'school_stamp',
        'school_logo',
        'provincial_logo',
        'pemda_logo',
        'kop_image',
        'combine_science_social',
        'is_published_to_students',
        'show_signature_image',
        'print_paper_size',
        'print_margin_top',
        'print_margin_right',
        'print_margin_bottom',
        'print_margin_left',
        'print_first_page',
        'headmaster_label',
        'nip_label',
        'headmaster_signature_position',
        'show_homeroom_name',
        'walas_empty_page_signature',
        'cocurricular_mode',
        'cocurricular_themes',
        'subject_group_labels',
        'skl_number_prefix',
        'skl_announcement_number',
        'skl_opening_text',
        'skl_closing_text',
        'skl_score_column_title',
        'skl_score_decimals',
        'skl_average_decimals',
        'skl_show_average_row',
        'skl_show_photo',
        'skl_student_name_format',
        'skl_show_curriculum_col',
        'skl_kop_percentage',
        'notes',
        'erapor_web_url',
        'erapor_web_username',
        'erapor_web_password',
        'erapor_web_semester',
        'erapor_web_beban',
        'erapor_web_last_synced_at',
        'erapor_web_last_summary',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_locked' => 'boolean',
            'combine_science_social' => 'boolean',
            'is_published_to_students' => 'boolean',
            'show_signature_image' => 'boolean',
            'show_homeroom_name' => 'boolean',
            'walas_empty_page_signature' => 'boolean',
            'skl_show_average_row' => 'boolean',
            'skl_show_photo' => 'boolean',
            'skl_show_curriculum_col' => 'boolean',
            'semester_ordinal' => 'integer',
            'print_margin_top' => 'integer',
            'print_margin_right' => 'integer',
            'print_margin_bottom' => 'integer',
            'print_margin_left' => 'integer',
            'print_first_page' => 'integer',
            'skl_score_decimals' => 'integer',
            'skl_average_decimals' => 'integer',
            'skl_kop_percentage' => 'integer',
            'cocurricular_themes' => 'array',
            'subject_group_labels' => 'array',
            'erapor_web_last_summary' => 'array',
            'report_date' => 'date',
            'mid_term_report_date' => 'date',
            'erapor_web_last_synced_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Menghasilkan deklarasi CSS @page sesuai ukuran kertas (A4/F4) dan margin cetak e-Rapor.
     */
    public function pageCss(string $orientation = 'portrait'): string
    {
        $isFolio = strtoupper((string) ($this->print_paper_size ?? 'A4')) === 'F4';
        $sizeCss = $isFolio
            ? ($orientation === 'landscape' ? '330mm 215mm' : '215mm 330mm')
            : "A4 {$orientation}";

        $top = max(5, (int) ($this->print_margin_top ?? 15));
        $right = max(5, (int) ($this->print_margin_right ?? 15));
        $bottom = max(5, (int) ($this->print_margin_bottom ?? 15));
        $left = max(5, (int) ($this->print_margin_left ?? 15));

        return "@page { size: {$sizeCss}; margin: {$top}mm {$right}mm {$bottom}mm {$left}mm; }";
    }

    public function usesKokurikuler2025(): bool
    {
        return ($this->cocurricular_mode ?? 'kokurikuler_2025') !== 'p5_legacy';
    }

    /**
     * Daftar kelompok mata pelajaran resmi e-Rapor SMA Versi 2025.1.
     *
     * @return array<string, array{name: string, active: bool}>
     */
    public static function defaultSubjectGroupRegistry(): array
    {
        return [
            'A' => ['name' => 'Mata Pelajaran Wajib', 'active' => true],
            'B' => ['name' => 'Mata Pelajaran Pilihan', 'active' => true],
            'C' => ['name' => 'Muatan Lokal', 'active' => true],
            'D' => ['name' => 'Kelompok B (Umum)', 'active' => false],
            'E' => ['name' => 'Kelompok C (Peminatan)', 'active' => false],
            'F' => ['name' => 'Muatan Lokal', 'active' => true],
            'H' => ['name' => 'Kelompok Vokasi dan Prakarya', 'active' => false],
        ];
    }

    /**
     * Mengembalikan daftar kelompok mapel yang aktif/disesuaikan.
     *
     * @return array<string, array{name: string, active: bool}>
     */
    public function resolvedSubjectGroupRegistry(): array
    {
        $defaults = self::defaultSubjectGroupRegistry();
        $saved = is_array($this->subject_group_labels) ? $this->subject_group_labels : [];

        foreach ($defaults as $code => $meta) {
            if (isset($saved[$code]) && is_array($saved[$code])) {
                $defaults[$code] = [
                    'name' => trim((string) ($saved[$code]['name'] ?? $meta['name'])) ?: $meta['name'],
                    'active' => (bool) ($saved[$code]['active'] ?? $meta['active']),
                ];
            }
        }

        return $defaults;
    }

    /**
     * Nama tampilan kelompok mapel berdasarkan kode kelompok (A, B, C/F).
     */
    public function subjectGroupName(string $code): string
    {
        $registry = $this->resolvedSubjectGroupRegistry();

        return $registry[$code]['name'] ?? match ($code) {
            'A' => 'Mata Pelajaran Wajib',
            'B' => 'Mata Pelajaran Pilihan',
            'C', 'F' => 'Muatan Lokal',
            default => "Kelompok {$code}",
        };
    }

    /**
     * Mengembalikan daftar tema Kokurikuler 2025 beserta status Aktif/Tidak Aktif.
     *
     * @return array<int, array{name: string, active: bool}>
     */
    public function resolvedCocurricularThemes(): array
    {
        $saved = $this->cocurricular_themes;
        if (is_array($saved) && ! empty($saved)) {
            $normalized = [];
            foreach ($saved as $item) {
                if (is_array($item) && ! empty(trim((string) ($item['name'] ?? '')))) {
                    $normalized[] = [
                        'name' => trim((string) $item['name']),
                        'active' => (bool) ($item['active'] ?? true),
                    ];
                }
            }
            if (! empty($normalized)) {
                return $normalized;
            }
        }

        $items = [];
        foreach (KurnasCocurricularProject::COCURRICULAR_THEMES as $index => $themeName) {
            $items[] = [
                'name' => $themeName,
                'active' => $index === 0 || $index < 7,
            ];
        }

        return $items;
    }

    /**
     * Memformat nama peserta didik untuk SKL & Transkrip sesuai setting e-Rapor SMA 2025.1.
     */
    public function formatStudentName(string $name): string
    {
        return match ($this->skl_student_name_format ?? 'upper') {
            'title' => mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8'),
            'original' => $name,
            default => mb_strtoupper($name, 'UTF-8'),
        };
    }

    /**
     * URL Logo Pemda untuk dokumen cetak (kustom e-Rapor atau logo provinsi bawaan).
     */
    public function resolvedPemdaLogoUrl(?SchoolIdentity $identity = null): string
    {
        if (! empty($this->pemda_logo)) {
            return asset('storage/'.ltrim($this->pemda_logo, '/'));
        }
        if (! empty($this->provincial_logo)) {
            return asset('storage/'.ltrim($this->provincial_logo, '/'));
        }
        if (file_exists(public_path('images/logo-jabar.png'))) {
            return asset('images/logo-jabar.png');
        }

        return asset('images/logo-tutwuri.png');
    }

    /**
     * URL Logo Sekolah untuk dokumen cetak (kustom e-Rapor atau Master Data Identitas Sekolah).
     */
    public function resolvedSchoolLogoUrl(?SchoolIdentity $identity = null): string
    {
        if (! empty($this->school_logo)) {
            return asset('storage/'.ltrim($this->school_logo, '/'));
        }
        if ($identity && $identity->has_logo) {
            return (string) $identity->logo_url;
        }
        if (file_exists(public_path('images/logo-sma1.png'))) {
            return asset('images/logo-sma1.png');
        }

        return asset('images/logo-tutwuri.png');
    }

    /**
     * URL banner Kop Sekolah penuh jika diunggah (981x262 standar e-Rapor SMA).
     */
    public function resolvedKopImageUrl(?SchoolIdentity $identity = null): ?string
    {
        if (! empty($this->kop_image)) {
            return asset('storage/'.ltrim($this->kop_image, '/'));
        }
        if ($identity && $identity->has_header_image) {
            return $identity->header_image_url;
        }

        return null;
    }

    public function resolvedEraporWebUrl(): string
    {
        $url = trim((string) ($this->erapor_web_url ?? ''));

        return rtrim($url !== '' ? $url : 'https://erapor.sman1lengkong.school', '/');
    }

    public function resolvedEraporWebUsername(): string
    {
        $user = trim((string) ($this->erapor_web_username ?? ''));

        return $user !== '' ? $user : 'administrator';
    }

    public function getDecryptedEraporWebPassword(): string
    {
        $stored = (string) ($this->erapor_web_password ?? '');
        if ($stored === '') {
            return 'administrator1';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return '';
        }
    }

    public function setEncryptedEraporWebPassword(?string $plainPassword): void
    {
        $clean = trim((string) $plainPassword);
        if ($clean === '') {
            return;
        }

        $this->erapor_web_password = Crypt::encryptString($clean);
    }

    public function resolvedEraporWebSemester(): string
    {
        $explicit = trim((string) ($this->erapor_web_semester ?? ''));
        if ($explicit !== '' && strtolower($explicit) !== 'auto') {
            return $explicit;
        }

        $yearName = (string) ($this->academicYear?->name ?? '');
        if (preg_match('/(\d{4})/', $yearName, $match)) {
            $semDigit = (string) $this->semester === '2' ? '2' : '1';

            return $match[1].$semDigit;
        }

        return '20242';
    }

    /**
     * Apakah hasil Rapor Kurnas saat ini ditampilkan kepada siswa & portal orang tua.
     */
    public static function isPublishedToStudents(): bool
    {
        try {
            $setting = self::query()
                ->where('is_active', true)
                ->first() ?? self::query()->latest('id')->first();

            return $setting ? (bool) $setting->is_published_to_students : true;
        } catch (Throwable) {
            return true;
        }
    }
}
