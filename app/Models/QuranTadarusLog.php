<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuranTadarusLog extends Model
{
    use HasFactory;

    public const GROUP_SISWA = 'siswa';

    public const GROUP_GURU = 'guru';

    public const GROUP_KEPALA_SEKOLAH = 'kepala_sekolah';

    public const GROUP_TU = 'tu';

    public const GROUP_PENGAWAS = 'pengawas';

    public const MODE_DIGITAL = 'mushaf_digital';

    public const MODE_CETAK = 'mushaf_cetak';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_FLAGGED = 'flagged';

    public const STATUS_PENDING_MANUAL = 'pending_manual';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'participant_group',
        'school_class_id',
        'surah_number',
        'surah_name',
        'juz_number',
        'ayah_start',
        'ayah_end',
        'total_ayahs',
        'reading_mode',
        'started_at',
        'last_heartbeat_at',
        'completed_at',
        'reading_date',
        'active_seconds',
        'audio_seconds',
        'min_expected_seconds',
        'max_scrolled_ayah',
        'scroll_coverage_pct',
        'checkpoint_ayah',
        'checkpoint_question',
        'checkpoint_passed',
        'reflection_note',
        'witness_name',
        'validity_score',
        'verification_status',
        'flag_reason',
        'reviewed_by',
        'reviewed_at',
        'review_note',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'surah_number' => 'integer',
            'juz_number' => 'integer',
            'ayah_start' => 'integer',
            'ayah_end' => 'integer',
            'total_ayahs' => 'integer',
            'started_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'completed_at' => 'datetime',
            'reading_date' => 'date',
            'active_seconds' => 'integer',
            'audio_seconds' => 'integer',
            'min_expected_seconds' => 'integer',
            'max_scrolled_ayah' => 'integer',
            'scroll_coverage_pct' => 'integer',
            'checkpoint_ayah' => 'integer',
            'checkpoint_passed' => 'boolean',
            'validity_score' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Daftar label unsur warga sekolah peserta tadarus.
     *
     * @return array<string, string>
     */
    public static function participantGroupLabels(): array
    {
        return [
            self::GROUP_SISWA => 'Peserta Didik (Siswa)',
            self::GROUP_GURU => 'Dewan Guru (Pendidik)',
            self::GROUP_KEPALA_SEKOLAH => 'Kepala Sekolah',
            self::GROUP_TU => 'Staf Tata Usaha (Tendik)',
        ];
    }

    /**
     * Label status verifikasi tadarus.
     *
     * @return array<string, string>
     */
    public static function verificationStatusLabels(): array
    {
        return [
            self::STATUS_IN_PROGRESS => 'Sedang Membaca',
            self::STATUS_VERIFIED => 'Terverifikasi Sistem',
            self::STATUS_APPROVED => 'Disetujui Pimpinan',
            self::STATUS_FLAGGED => 'Indikasi Anomali / Perlu Tinjauan',
            self::STATUS_PENDING_MANUAL => 'Menunggu Verifikasi Manual',
            self::STATUS_REJECTED => 'Ditolak / Tidak Valid',
        ];
    }

    public static function countedStatuses(): array
    {
        return [self::STATUS_VERIFIED, self::STATUS_APPROVED];
    }

    /**
     * Menentukan unsur warga sekolah (Siswa, Guru, Kepala Sekolah, Staf TU) secara konsisten,
     * menghormati mode peran aktif hanya untuk akun pengguna yang sedang login.
     */
    public static function resolveParticipantGroup(User $user, ?bool $respectActiveSession = null): string
    {
        $useActive = $respectActiveSession ?? (auth()->check() && (int) auth()->id() === (int) $user->id);
        $activeRole = $useActive ? strtolower((string) $user->active_role) : strtolower((string) $user->role);

        $tuRoles = [
            'tu', 'staff', 'kepala_administrasi', 'tenaga_administrasi',
            'bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji',
            'operator', 'operator_dapodik', 'ta_kesiswaan', 'ta_kepegawaian',
            'ta_sarpras', 'ta_persuratan', 'tu_piket', 'kepala_perpustakaan',
            'pengelola_perpustakaan', 'pustakawan', 'kepala_laboratorium',
        ];

        $teacherRoles = [
            'guru', 'wali_kelas', 'wakasek_kurikulum', 'wakasek_kesiswaan',
            'wakasek_humas', 'wakasek_sarpras', 'kesiswaan', 'kurikulum',
            'koordinator_bk', 'koordinator_keagamaan', 'bk', 'guru_bk', 'konselor',
            'pembina_ekstra', 'guru_piket',
        ];

        if ($useActive && $activeRole !== '' && $activeRole !== 'all_roles') {
            if ($activeRole === 'pengawas_pembina') {
                return self::GROUP_PENGAWAS;
            }
            if ($activeRole === 'kepala_sekolah') {
                return self::GROUP_KEPALA_SEKOLAH;
            }
            if (in_array($activeRole, ['siswa', 'sekretaris_kelas', 'sekretaris_ekstra'], true)) {
                return self::GROUP_SISWA;
            }
            if (in_array($activeRole, $tuRoles, true)) {
                return self::GROUP_TU;
            }
            if (in_array($activeRole, $teacherRoles, true)) {
                return self::GROUP_GURU;
            }
        }

        $roles = array_map(
            static fn ($item) => strtolower((string) $item),
            array_filter(array_unique([$user->role, ...$user->all_roles]))
        );

        if (in_array('pengawas_pembina', $roles, true) && empty(array_intersect($roles, array_merge($teacherRoles, $tuRoles, ['kepala_sekolah', 'siswa', 'admin', 'super_admin'])))) {
            return self::GROUP_PENGAWAS;
        }

        if (in_array('kepala_sekolah', $roles, true)) {
            return self::GROUP_KEPALA_SEKOLAH;
        }

        // Cek apakah jabatan pada tabel teachers menunjukkan Kepala Sekolah
        $teacher = $user->relationLoaded('teacher') ? $user->teacher : $user->teacher()->first();
        if ($teacher) {
            $pos = strtolower((string) ($teacher->position ?? ''));
            if (str_contains($pos, 'kepala sekolah') || str_contains($pos, 'plt kepala')) {
                return self::GROUP_KEPALA_SEKOLAH;
            }
            if (($teacher->employment_type ?? '') === 'Tenaga Kependidikan') {
                return self::GROUP_TU;
            }
        }

        // Cek relasi employee / TU jika bukan pendidik
        if ($user->employee()->exists() && empty(array_intersect($roles, $teacherRoles))) {
            return self::GROUP_TU;
        }

        if (! empty(array_intersect($roles, $tuRoles)) && empty(array_intersect($roles, $teacherRoles))) {
            return self::GROUP_TU;
        }

        if (! empty(array_intersect($roles, $teacherRoles)) || $teacher !== null) {
            return self::GROUP_GURU;
        }

        if (in_array('siswa', $roles, true) || $user->student()->exists()) {
            return self::GROUP_SISWA;
        }

        // Admin murni tanpa role guru/siswa masuk ke kelompok TU / pengelola sekolah
        if (! empty(array_intersect($roles, ['admin', 'super_admin']))) {
            return self::GROUP_TU;
        }

        return self::GROUP_GURU;
    }

    public function getGroupLabelAttribute(): string
    {
        return self::participantGroupLabels()[$this->participant_group] ?? ucfirst($this->participant_group);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::verificationStatusLabels()[$this->verification_status] ?? ucfirst($this->verification_status);
    }

    public function getDurationFormattedAttribute(): string
    {
        $secs = max(0, (int) $this->active_seconds);
        $mins = intdiv($secs, 60);
        $rem = $secs % 60;

        if ($mins >= 60) {
            $hours = intdiv($mins, 60);
            $minsRem = $mins % 60;

            return "{$hours}j {$minsRem}m {$rem}d";
        }

        if ($mins > 0) {
            return "{$mins}m {$rem}d";
        }

        return "{$rem} detik";
    }

    public function getPaceSecondsPerAyahAttribute(): float
    {
        $count = max(1, (int) $this->total_ayahs);

        return round(((int) $this->active_seconds) / $count, 1);
    }

    public function isCountedValid(): bool
    {
        return in_array($this->verification_status, self::countedStatuses(), true);
    }
}
