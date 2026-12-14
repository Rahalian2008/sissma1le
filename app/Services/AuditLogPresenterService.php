<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogPresenterService
{
    /**
     * Canonical dimensions for grouping activity logs.
     *
     * @var array<string, array{label: string, short: string, color: string}>
     */
    public const DIMENSIONS = [
        'auth' => [
            'label' => 'Otentikasi & Sesi',
            'short' => 'Login/Sesi',
            'color' => 'emerald',
        ],
        'lms' => [
            'label' => 'LMS Pembelajaran',
            'short' => 'LMS',
            'color' => 'indigo',
        ],
        'cbt' => [
            'label' => 'Ujian Online (CBT)',
            'short' => 'CBT',
            'color' => 'violet',
        ],
        'attendance' => [
            'label' => 'Presensi & Piket',
            'short' => 'Presensi',
            'color' => 'cyan',
        ],
        'kurikulum' => [
            'label' => 'Kurikulum, Jadwal & Rapor Kurnas',
            'short' => 'Kurikulum',
            'color' => 'blue',
        ],
        'habits_religion' => [
            'label' => '7 Kebiasaan & Keagamaan',
            'short' => 'Pembiasaan',
            'color' => 'teal',
        ],
        'kesiswaan' => [
            'label' => 'Kesiswaan, Prestasi & Disiplin',
            'short' => 'Kesiswaan',
            'color' => 'amber',
        ],
        'bk' => [
            'label' => 'Bimbingan Konseling (BK)',
            'short' => 'BK',
            'color' => 'fuchsia',
        ],
        'library' => [
            'label' => 'Perpustakaan Sekolah',
            'short' => 'Perpus',
            'color' => 'sky',
        ],
        'admin_system' => [
            'label' => 'Administrasi, Master Data & Sistem',
            'short' => 'Admin/Sistem',
            'color' => 'slate',
        ],
    ];

    /**
     * Sensitive payload keys masked before display.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
        'token',
        'session_token',
    ];

    /**
     * Exact human-readable titles for known audit actions.
     *
     * @var array<string, string>
     */
    private const ACTION_TITLES = [
        'LOGIN' => 'Login ke Sistem',
        'LOGIN_2FA' => 'Login Sistem (Verifikasi 2FA)',
        'LOGIN_2FA_RECOVERY' => 'Login Sistem (Kode Pemulihan 2FA)',
        'LOGIN_REMEMBER' => 'Masuk Otomatis (Sesi Ingat Saya)',
        'LOGOUT' => 'Keluar dari Sistem (Logout)',
        'QUICK_ROLE_SWITCH' => 'Akses Simulasi / Switch Role Admin',
        'SWITCH_ACTIVE_ROLE' => 'Mengganti Peran Aktif Pengguna',
        'UPDATE_PROFILE' => 'Memperbarui Profil Akun',
        'ENABLE_2FA' => 'Mengaktifkan Otentikasi 2 Langkah',
        'DISABLE_2FA' => 'Menonaktifkan Otentikasi 2 Langkah',
        'REGENERATE_2FA_RECOVERY_CODES' => 'Membuat Ulang Kode Pemulihan 2FA',

        'LMS_ATTENDANCE_SELFIE_SUCCESS' => 'Presensi Selfie Mata Pelajaran LMS',
        'LMS_ATTENDANCE_SESSION_OPENED' => 'Membuka Sesi Presensi Mapel LMS',
        'LMS_ATTENDANCE_MANUAL_RECORDED' => 'Mencatat Presensi Mapel LMS Manual',
        'LMS_ATTENDANCE_UPDATED' => 'Memperbarui Presensi Mapel LMS',
        'LMS_MATERIAL_CREATED' => 'Membuat / Mengunggah Materi LMS',
        'LMS_AI_MATERIAL_GENERATED' => 'Membuat Materi LMS dengan AI',
        'LMS_ASSIGNMENT_CREATED' => 'Membuat Tugas LMS',
        'LMS_AI_ASSIGNMENT_GENERATED' => 'Membuat Tugas LMS dengan AI',
        'LMS_ASSIGNMENT_SUBMITTED' => 'Mengumpulkan Tugas LMS',
        'LMS_ASSIGNMENT_GRADED' => 'Memberi Nilai Tugas Siswa (LMS)',
        'LMS_QUIZ_CREATED' => 'Membuat Kuis LMS',
        'LMS_QUIZ_COMPLETED' => 'Menyelesaikan Kuis LMS',
        'LMS_AI_CBT_GENERATED' => 'Membuat Soal CBT / Kuis dengan AI',
        'LMS_ZOOM_CREATED' => 'Membuat Kelas Tatap Maya (Zoom)',
        'LMS_ZOOM_STUDENT_JOIN' => 'Bergabung ke Kelas Tatap Maya (Siswa)',
        'LMS_ZOOM_TEACHER_JOIN' => 'Membuka Kelas Tatap Maya (Guru)',
        'LMS_ZOOM_DELETED' => 'Menghapus Jadwal Tatap Maya',
        'LMS_SECURITY_BLOCK' => 'Terblokir Keamanan Sesi LMS',
        'LMS_SECURITY_UNBLOCK' => 'Membuka Blokir Siswa di LMS',
        'LMS_SECURITY_UNBLOCK_ALL' => 'Membuka Semua Blokir Siswa di LMS',
        'LMS_SECURITY_TOGGLED' => 'Mengubah Mode Keamanan Kelas LMS',
        'LMS_PULLED_FROM_CURRICULUM_TIMETABLE' => 'Menarik Jadwal KBM ke Kelas LMS',
        'LMS_COURSE_CLASS_UPDATED' => 'Memperbarui Pengaturan Kelas LMS',
        'LMS_COURSE_CLASS_STATUS_TOGGLED' => 'Mengubah Status Aktif Kelas LMS',
        'LMS_KKTP_UPDATED' => 'Memperbarui Nilai KKTP Kelas LMS',
        'LMS_IMPORT_FROM_CLASS' => 'Mengimpor Materi/Tugas dari Kelas Lain',
        'LMS_IMPORT_PACKAGE_JSON' => 'Mengimpor Paket Konten LMS (JSON)',
        'LMS_STUDENT_TEACHER_REFLECTION_CREATED' => 'Mengisi Refleksi Pembelajaran LMS',
        'LMS_STUDENT_REFLECTION_OUTSIDE_SCHEDULE' => 'Mengisi Refleksi di Luar Jadwal LMS',

        'CBT_EXAM_CREATED' => 'Membuat Jadwal Ujian Online (CBT)',
        'CBT_EXAM_UPDATED' => 'Memperbarui Ujian Online (CBT)',
        'CBT_EXAM_STARTED' => 'Memulai Sesi Ujian Online (CBT)',
        'CBT_EXAM_FINISHED' => 'Menyelesaikan & Submit Ujian CBT',
        'CBT_ROOM_ASSIGNED' => 'Mengatur Penempatan Ruang Ujian CBT',

        'ATTENDANCE_SELFIE_SUCCESS' => 'Presensi Harian Masuk (Selfie)',
        'ATTENDANCE_CHECKOUT_SUCCESS' => 'Presensi Harian Pulang (Selfie)',
        'ATTENDANCE_QR_SUCCESS' => 'Presensi Harian Masuk (Scan QR)',
        'ATTENDANCE_QR_CHECKOUT_SUCCESS' => 'Presensi Harian Pulang (Scan QR)',
        'ATTENDANCE_QR_CARD_SUCCESS' => 'Presensi Harian Masuk (Kartu QR)',
        'ATTENDANCE_CARD_CHECKOUT_SUCCESS' => 'Presensi Harian Pulang (Kartu QR)',
        'ATTENDANCE_RFID_SUCCESS' => 'Presensi Harian Masuk (Kartu RFID)',
        'ATTENDANCE_RFID_CHECKOUT_SUCCESS' => 'Presensi Harian Pulang (Kartu RFID)',
        'ATTENDANCE_FACE_SUCCESS' => 'Presensi Harian Masuk (Face Recognition)',
        'ATTENDANCE_FACE_CHECKOUT_SUCCESS' => 'Presensi Harian Pulang (Face Recognition)',
        'ATTENDANCE_OUT_OF_GEOFENCE' => 'Percobaan Presensi di Luar Radius Sekolah',
        'ATTENDANCE_REJECTED' => 'Percobaan Presensi Ditolak Sistem',
        'ATTENDANCE_LEAVE_SUBMITTED' => 'Mengajukan Izin / Sakit Presensi',
        'ATTENDANCE_LEAVE_APPROVED' => 'Menyetujui Pengajuan Izin Siswa',
        'ATTENDANCE_LEAVE_REJECTED' => 'Menolak Pengajuan Izin Siswa',
        'LEAVE_REQUEST_REJECTED' => 'Pengajuan Izin Tidak Memenuhi Syarat',
        'ATTENDANCE_MANUAL_RECORDED' => 'Mencatat Presensi Siswa Manual',
        'ATTENDANCE_BULK_MANUAL_RECORDED' => 'Mencatat Presensi Kelas Massal',
        'CREATE_QR_SESSION' => 'Membuka Sesi Presensi QR Code',
        'PAIR_STUDENT_RFID' => 'Menautkan Kartu RFID Siswa',
        'VERIFY_ATTENDANCE' => 'Memverifikasi Kehadiran Siswa',
        'UPDATE_ATTENDANCE' => 'Memperbarui Data Presensi',
        'DELETE_ATTENDANCE' => 'Menghapus Data Presensi',
        'PICKET_SCHEDULE_CREATED' => 'Mengatur Jadwal Guru Piket',
        'RFID_UNKNOWN_UID' => 'Pemindaian Kartu RFID Tidak Terdaftar',
        'FACE_RECOGNITION_UNKNOWN_STUDENT' => 'Pemindaian Wajah Tidak Dikenali',
        'UPDATE_ATTENDANCE_DEVICE' => 'Memperbarui Perangkat / Kios Presensi',

        'UPDATE_HABIT_LOG' => 'Mengisi Jurnal 7 Kebiasaan Anak Indonesia Hebat',
        'TAHFIDZ_DEPOSIT_RECORDED' => 'Mencatat Setoran Hafalan (Tahfidz)',
        'TAHFIDZ_RECORD_UPDATED' => 'Memperbarui Catatan Hafalan (Tahfidz)',
        'WORSHIP_ATTENDANCE_LOGGED' => 'Mencatat Presensi Ibadah / Keagamaan',

        'INPUT_PRESTASI' => 'Mencatat Prestasi Siswa',
        'VERIFY_PRESTASI' => 'Memverifikasi Prestasi Siswa',
        'UPDATE_PRESTASI' => 'Memperbarui Data Prestasi Siswa',
        'DELETE_PRESTASI' => 'Menghapus Data Prestasi Siswa',
        'INPUT_PELANGGARAN' => 'Mencatat Pelanggaran Tata Tertib',
        'VERIFY_PELANGGARAN' => 'Memverifikasi Pelanggaran Tata Tertib',
        'DELETE_PELANGGARAN' => 'Menghapus Catatan Pelanggaran',

        'CURRICULUM_CP_CREATED' => 'Menambahkan Capaian Pembelajaran (CP)',
        'CURRICULUM_TP_CREATED' => 'Menambahkan Tujuan Pembelajaran (TP)',
        'LESSON_PLAN_CREATED' => 'Menyusun Modul Ajar / RPP',
        'LESSON_PLAN_SUBMITTED' => 'Mengajukan Telaah Modul Ajar / RPP',
        'LESSON_PLAN_REVIEWED' => 'Meninjau / Menelaah Modul Ajar',
        'QUESTION_BANK_CREATED' => 'Menambahkan Soal ke Bank Soal',
        'REMEDIATION_PLAN_CREATED' => 'Membuat Program Remedial / Pengayaan',
        'TIMETABLE_CREATED' => 'Membuat Versi Jadwal KBM',
        'TIMETABLE_GENERATED' => 'Menjalankan Generate Jadwal Anti-Bentrok',
        'TIMETABLE_PUBLISHED_AND_SYNCED' => 'Mempublikasikan & Sinkronkan Jadwal KBM',

        'CREATE_GUIDANCE_RECORD' => 'Mencatat Layanan Bimbingan / Konseling',
        'CREATE_LIBRARY_BOOK' => 'Menambahkan Koleksi Buku Perpustakaan',
        'UPDATE_LIBRARY_BOOK' => 'Memperbarui Data Buku Perpustakaan',
        'DELETE_LIBRARY_BOOK' => 'Menghapus Data Buku Perpustakaan',
        'SYNC_LIBRARY_MEMBERS' => 'Menyinkronkan Anggota Perpustakaan',
        'RESET_LIBRARY_LEADERBOARD' => 'Mereset Papan Peringkat Literasi Perpus',

        'CREATE_STUDENT' => 'Menambahkan Data Siswa Baru',
        'UPDATE_STUDENT' => 'Memperbarui Data Siswa',
        'DELETE_STUDENT' => 'Menghapus Data Siswa',
        'ENROLL_STUDENT_FACE' => 'Mendaftarkan Data Wajah Siswa',
        'DELETE_STUDENT_FACE' => 'Menghapus Data Wajah Siswa',
        'CREATE_TEACHER' => 'Menambahkan Data Guru / PTK',
        'UPDATE_TEACHER' => 'Memperbarui Data Guru / PTK',
        'DELETE_TEACHER' => 'Menghapus Data Guru / PTK',
        'RESTORE_STAFF' => 'Memulihkan Akun Guru / Staf Terhapus',
        'CREATE_CLASS' => 'Menambahkan Data Rombel / Kelas',
        'UPDATE_CLASS' => 'Memperbarui Data Rombel / Kelas',
        'DELETE_CLASS' => 'Menghapus Data Rombel / Kelas',
        'CREATE_EXTRACURRICULAR' => 'Menambahkan Kegiatan Ekstrakurikuler',
        'UPDATE_EXTRACURRICULAR' => 'Memperbarui Data Ekstrakurikuler',
        'DELETE_EXTRACURRICULAR' => 'Menghapus Data Ekstrakurikuler',
        'ADD_EXTRACURRICULAR_MEMBER' => 'Menambahkan Anggota Ekstrakurikuler',
        'REMOVE_EXTRACURRICULAR_MEMBER' => 'Mengeluarkan Anggota Ekstrakurikuler',
        'UPDATE_EXTRACURRICULAR_MEMBER_ROLE' => 'Mengubah Peran Anggota Ekstrakurikuler',
        'CREATE_ACADEMIC_YEAR' => 'Menambahkan Tahun Pelajaran Baru',
        'UPDATE_ACADEMIC_YEAR' => 'Memperbarui Tahun Pelajaran',
        'DELETE_ACADEMIC_YEAR' => 'Menghapus Tahun Pelajaran',
        'SET_ACTIVE_ACADEMIC_YEAR' => 'Mengaktifkan Tahun Pelajaran',
        'CREATE_SCHOOL_BELL' => 'Menambahkan Jadwal Bel Sekolah',
        'UPDATE_SCHOOL_BELL' => 'Memperbarui Jadwal Bel Sekolah',
        'DELETE_SCHOOL_BELL' => 'Menghapus Jadwal Bel Sekolah',
        'RESET_DEFAULT_SCHOOL_BELLS' => 'Mereset Bel Sekolah ke Pengaturan Awal',
        'CREATE_HOLIDAY' => 'Menambahkan Hari Libur Sekolah',
        'UPDATE_HOLIDAY' => 'Memperbarui Data Hari Libur',
        'DELETE_HOLIDAY' => 'Menghapus Data Hari Libur',
        'UPDATE_APP_NAME' => 'Mengubah Nama Aplikasi Sekolah',
        'UPDATE_SCHOOL_LOGO' => 'Memperbarui Logo Sekolah',
        'DELETE_SCHOOL_LOGO' => 'Menghapus Logo Sekolah',
        'UPDATE_SCHOOL_KOP' => 'Memperbarui Kop Surat Resmi',
        'DELETE_SCHOOL_KOP' => 'Menghapus Kop Surat Resmi',
        'UPDATE_SCHOOL_PROFILE' => 'Memperbarui Profil & Identitas Sekolah',
        'UPDATE_SCHOOL_SETTINGS' => 'Memperbarui Pengaturan Sistem Sekolah',
        'SYSTEM_AUTO_UPDATE' => 'Pembaruan Sistem Otomatis',
        'print' => 'Mencetak Laporan / Dokumen Sistem',
        'export' => 'Mengekspor Data / Laporan Sistem',
        'view' => 'Melihat Data / Pratinjau Dokumen',
        'create' => 'Menambahkan Data Baru',
        'update' => 'Memperbarui Data',
        'delete' => 'Menghapus Data',
        'sync' => 'Menyinkronkan Data Modul',
        'ai_analysis' => 'Menjalankan Analisis AI Sekolah',
    ];

    /**
     * Habit names mapped by ID 1..7 for crisp formatting when details are present.
     *
     * @var array<int, string>
     */
    private const HABIT_NAMES = [
        1 => 'Bangun Pagi',
        2 => 'Beribadah',
        3 => 'Berolahraga',
        4 => 'Makan Sehat dan Bergizi',
        5 => 'Gemar Belajar',
        6 => 'Bermasyarakat',
        7 => 'Tidur Cepat',
    ];

    /**
     * Resolve dimension key for an audit record or action/type pair.
     */
    public static function inferModule(?string $action, ?string $auditableType = null, ?string $explicitModule = null): string
    {
        if ($explicitModule !== null && $explicitModule !== '') {
            $mod = strtolower(trim($explicitModule));

            if (isset(self::DIMENSIONS[$mod])) {
                return $mod;
            }
            if (in_array($mod, ['akpd', 'konferensi_kasus', 'rujukan_bk', 'rpl_bk', 'buku_induk_bk', 'bk_tracer_alumni', 'bk_konseling', 'guidance'], true)) {
                return 'bk';
            }
            if (in_array($mod, ['kesiswaan', 'prestasi', 'pelanggaran', 'pilketos', 'election'], true)) {
                return 'kesiswaan';
            }
            if (in_array($mod, ['school_exit_permit', 'attendance', 'presensi', 'piket'], true)) {
                return 'attendance';
            }
            if (in_array($mod, ['lms', 'pembelajaran'], true)) {
                return 'lms';
            }
            if (in_array($mod, ['cbt', 'ujian'], true)) {
                return 'cbt';
            }
            if (in_array($mod, ['kurikulum', 'rapor_kurnas', 'kurnas', 'jadwal_kbm', 'timetable'], true)) {
                return 'kurikulum';
            }
            if (in_array($mod, ['habit', 'habits', 'tahfidz', 'tadarus', 'keagamaan', 'worship'], true)) {
                return 'habits_religion';
            }
            if (in_array($mod, ['library', 'perpustakaan', 'perpus'], true)) {
                return 'library';
            }
            if (in_array($mod, ['auth', 'login', 'session'], true)) {
                return 'auth';
            }
        }

        $act = strtoupper((string) $action);
        $type = (string) $auditableType;

        if (in_array($act, AuditLog::SESSION_BOUNDARY_ACTIONS, true) || in_array($act, [
            'SWITCH_ACTIVE_ROLE',
            'UPDATE_PROFILE',
            'ENABLE_2FA',
            'DISABLE_2FA',
            'REGENERATE_2FA_RECOVERY_CODES',
        ], true)) {
            return 'auth';
        }

        if (str_starts_with($act, 'CBT_') || str_contains($type, 'Cbt')) {
            return 'cbt';
        }

        if (str_starts_with($act, 'LMS_') || str_contains($type, 'Lms') || $type === 'CourseClass') {
            return 'lms';
        }

        if (
            str_contains($act, 'ATTENDANCE')
            || str_contains($act, 'RFID')
            || str_contains($act, 'FACE_RECOGNITION')
            || str_contains($act, 'QR_SESSION')
            || str_contains($act, 'PICKET')
            || str_contains($act, 'LEAVE_REQUEST')
            || in_array($type, ['Attendance', 'AttendanceSession', 'PicketSchedule', 'EarlyLeaveRequest', 'SchoolExitPermit'], true)
        ) {
            return 'attendance';
        }

        if (
            str_contains($act, 'CURRICULUM')
            || str_contains($act, 'LESSON_PLAN')
            || str_contains($act, 'TIMETABLE')
            || str_contains($act, 'KURNAS')
            || str_contains($act, 'RAPOR')
            || str_contains($act, 'QUESTION_BANK')
            || str_contains($act, 'REMEDIATION')
            || str_contains($type, 'Kurnas')
            || in_array($type, ['CurriculumTimetable', 'LessonPlan', 'LearningOutcome', 'LearningObjective', 'QuestionBank', 'TeachingJournal'], true)
        ) {
            return 'kurikulum';
        }

        if (
            str_contains($act, 'HABIT')
            || str_contains($act, 'TAHFIDZ')
            || str_contains($act, 'TADARUS')
            || str_contains($act, 'WORSHIP')
            || in_array($type, ['HabitDailyLog', 'QuranTahfidzRecord', 'QuranTadarusLog', 'WorshipAttendance'], true)
        ) {
            return 'habits_religion';
        }

        if (
            str_contains($act, 'PRESTASI')
            || str_contains($act, 'PELANGGARAN')
            || str_contains($act, 'ACHIEVEMENT')
            || str_contains($act, 'VIOLATION')
            || in_array($type, ['Achievement', 'Violation', 'Election', 'ElectionVote'], true)
        ) {
            return 'kesiswaan';
        }

        if (str_contains($act, 'GUIDANCE') || str_starts_with($type, 'Bk') || $type === 'GuidanceRecord') {
            return 'bk';
        }

        if (str_contains($act, 'LIBRARY') || str_starts_with($type, 'Library')) {
            return 'library';
        }

        return 'admin_system';
    }

    /**
     * Build complete human-readable presentation payload for a single AuditLog record.
     *
     * @return array{
     *     module_key: string,
     *     module_label: string,
     *     module_short: string,
     *     module_color: string,
     *     title: string,
     *     summary: string,
     *     target_label: string,
     *     changes: array<int, array{key: string, old: ?string, new: ?string}>,
     *     is_login: bool,
     *     is_session_boundary: bool,
     *     is_simulation: bool,
     *     actor_label: ?string
     * }
     */
    public static function present(AuditLog $log): array
    {
        $rawNew = is_array($log->new_values) ? $log->new_values : [];
        $rawOld = is_array($log->old_values) ? $log->old_values : [];

        $explicitModule = $log->module ?? ($rawNew['_module'] ?? null);
        $explicitDesc = $log->description ?? ($rawNew['_description'] ?? null);

        $moduleKey = self::inferModule($log->action, $log->auditable_type, $explicitModule);
        $dim = self::DIMENSIONS[$moduleKey] ?? self::DIMENSIONS['admin_system'];

        $actionKey = (string) $log->action;
        $upperAction = strtoupper($actionKey);

        $title = self::ACTION_TITLES[$actionKey]
            ?? self::ACTION_TITLES[$upperAction]
            ?? self::humanizeFallbackAction($actionKey, $explicitModule);

        $isLogin = in_array($actionKey, AuditLog::LOGIN_ACTIONS, true)
            || in_array($upperAction, AuditLog::LOGIN_ACTIONS, true);
        $isSessionBoundary = in_array($actionKey, AuditLog::SESSION_BOUNDARY_ACTIONS, true)
            || in_array($upperAction, AuditLog::SESSION_BOUNDARY_ACTIONS, true);
        $isSimulation = $upperAction === 'QUICK_ROLE_SWITCH'
            || ! empty($rawNew['impersonated_by'])
            || ($log->actor_id !== null && (int) $log->actor_id !== (int) $log->user_id);

        $actorLabel = null;
        if ($log->actor_id !== null && (int) $log->actor_id !== (int) $log->user_id) {
            $actorName = $log->relationLoaded('actor') && $log->actor
                ? $log->actor->name
                : ($rawNew['actor_name'] ?? $rawNew['impersonated_by'] ?? 'Administrator');
            $actorLabel = 'Dieksekusi Admin via Switch Role oleh '.$actorName;
        } elseif (! empty($rawNew['impersonated_by'])) {
            $actorLabel = 'Melalui sesi simulasi '.$rawNew['impersonated_by'];
        }

        $targetLabel = self::formatTargetLabel($log->auditable_type, $log->auditable_id);
        $summary = self::buildSummary($log, $title, $explicitDesc, $rawOld, $rawNew, $targetLabel);
        $changes = self::extractChanges($rawOld, $rawNew);

        return [
            'module_key' => $moduleKey,
            'module_label' => $dim['label'],
            'module_short' => $dim['short'],
            'module_color' => $dim['color'],
            'title' => $title,
            'summary' => $summary,
            'target_label' => $targetLabel,
            'changes' => $changes,
            'is_login' => $isLogin,
            'is_session_boundary' => $isSessionBoundary,
            'is_simulation' => $isSimulation,
            'actor_label' => $actorLabel,
        ];
    }

    /**
     * Build a clear, descriptive Indonesian sentence describing what occurred.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private static function buildSummary(
        AuditLog $log,
        string $title,
        ?string $explicitDesc,
        array $old,
        array $new,
        string $targetLabel
    ): string {
        if (is_string($explicitDesc) && trim($explicitDesc) !== '') {
            return trim($explicitDesc);
        }

        $action = strtoupper((string) $log->action);

        if ($action === 'LOGIN') {
            $role = self::formatRole($new['role'] ?? null);
            $method = ($new['method'] ?? '') === 'password_remember' ? 'dengan Ingat Saya (Remember Me)' : 'dengan kredensial';

            return "Berhasil masuk ke sistem {$method}".($role ? " sebagai {$role}." : '.');
        }

        if ($action === 'LOGIN_REMEMBER') {
            $role = self::formatRole($new['role'] ?? null);

            return 'Masuk kembali ke sistem melalui sesi otomatis / cookie "Ingat Saya"'.($role ? " ({$role})." : '.');
        }

        if ($action === 'LOGIN_2FA') {
            return 'Berhasil login setelah lolos verifikasi kode Google Authenticator (2FA).';
        }

        if ($action === 'LOGIN_2FA_RECOVERY') {
            $rem = $new['remaining_codes'] ?? null;

            return 'Berhasil login menggunakan kode pemulihan cadangan 2FA'.($rem !== null ? " (sisa {$rem} kode)." : '.');
        }

        if ($action === 'LOGOUT') {
            return 'Menutup sesi kerja dan keluar dari aplikasi secara normal.';
        }

        if ($action === 'QUICK_ROLE_SWITCH') {
            $role = self::formatRole($new['switched_to'] ?? null) ?: '-';
            $actor = $new['actor_name'] ?? 'Super Admin';
            if (! empty($new['simulation_only'])) {
                return "{$actor} mengaktifkan mode simulasi read-only sebagai {$role}.";
            }

            return "Sesi akun dibuka oleh {$actor} menggunakan fitur Quick Switch ke peran {$role}.";
        }

        if ($action === 'SWITCH_ACTIVE_ROLE') {
            $active = ($new['active_role'] ?? '') === 'all_roles'
                ? 'Semua Peran (Akses Gabungan)'
                : (self::formatRole($new['active_role'] ?? null) ?: '-');

            return "Mengalihkan tampilan & hak akses aktif menjadi: {$active}.";
        }

        if ($action === 'LMS_ASSIGNMENT_SUBMITTED') {
            $task = $new['assignment'] ?? $targetLabel;
            $status = ! empty($new['is_late']) ? 'Terlambat' : 'Tepat waktu';
            $file = ! empty($new['has_file']) ? 'dengan lampiran berkas' : 'tanpa lampiran berkas';

            return "Mengumpulkan tugas LMS \"{$task}\" ({$status}, {$file}).";
        }

        if ($action === 'LMS_ATTENDANCE_SELFIE_SUCCESS') {
            $meeting = $new['meeting'] ?? $targetLabel;

            return "Melakukan presensi selfie mata pelajaran pada sesi: {$meeting}.";
        }

        if ($action === 'LMS_ASSIGNMENT_GRADED') {
            $score = $new['score'] ?? null;
            $student = $new['student'] ?? ($new['student_name'] ?? 'siswa');

            return "Memberi penilaian tugas LMS untuk {$student}".($score !== null ? " dengan skor {$score}." : '.');
        }

        if ($action === 'UPDATE_HABIT_LOG') {
            $habitId = isset($new['habit_id']) ? (int) $new['habit_id'] : 0;
            $habitName = self::HABIT_NAMES[$habitId] ?? ($habitId > 0 ? "Kebiasaan #{$habitId}" : 'Kebiasaan Harian');
            $completed = ! empty($new['is_completed']) ? 'Selesai / Terlaksana' : 'Belum Selesai';

            return "Mengisi jurnal pembiasaan \"{$habitName}\" — status: {$completed}.";
        }

        if ($action === 'TAHFIDZ_DEPOSIT_RECORDED' || $action === 'TAHFIDZ_RECORD_UPDATED') {
            $surah = $new['surah_name'] ?? ($new['surah'] ?? null);
            $ayat = $new['ayat_range'] ?? ($new['ayat'] ?? null);
            $student = $new['student_name'] ?? ($new['student'] ?? null);
            $parts = array_filter([
                $student ? "Siswa: {$student}" : null,
                $surah ? "Surah {$surah}".($ayat ? " ayat {$ayat}" : '') : null,
                isset($new['overall_grade']) ? "Predikat: {$new['overall_grade']}" : null,
            ]);

            return $parts !== [] ? $title.' — '.implode(' • ', $parts).'.' : $title." ({$targetLabel}).";
        }

        if (str_contains($action, 'WEBSITE_STAFF')) {
            $name = $new['name'] ?? ($new['id'] ?? $targetLabel);

            return "{$title} pada portal website sekolah ({$name}).";
        }

        // Generic intelligent summary built from available new_values
        $cleanNew = array_diff_key($new, array_flip(array_merge(self::SENSITIVE_KEYS, ['_module', '_description', 'actor_id'])));
        if ($cleanNew !== []) {
            $snippets = [];
            foreach ($cleanNew as $k => $v) {
                if (count($snippets) >= 4) {
                    break;
                }
                $formattedVal = self::stringifyValue($v);
                if ($formattedVal === '') {
                    continue;
                }
                $snippets[] = self::humanizeKey((string) $k).': '.$formattedVal;
            }
            if ($snippets !== []) {
                return "{$title} — ".implode(' • ', $snippets).'.';
            }
        }

        if ($old !== []) {
            return "{$title} pada {$targetLabel} (memperbarui data sebelumnya).";
        }

        return "{$title} ({$targetLabel}).";
    }

    /**
     * Extract clean field diffs or recorded metadata for timeline table display.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<int, array{key: string, old: ?string, new: ?string}>
     */
    private static function extractChanges(array $old, array $new): array
    {
        $ignored = array_flip(array_merge(self::SENSITIVE_KEYS, ['_module', '_description', 'actor_id', 'impersonated_by']));
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));

        $changes = [];
        foreach ($keys as $key) {
            if (isset($ignored[$key])) {
                continue;
            }

            $oldVal = array_key_exists($key, $old) ? self::stringifyValue($old[$key]) : null;
            $newVal = array_key_exists($key, $new) ? self::stringifyValue($new[$key]) : null;

            if ($oldVal === null && ($newVal === null || $newVal === '')) {
                continue;
            }

            $changes[] = [
                'key' => self::humanizeKey((string) $key),
                'old' => $oldVal,
                'new' => $newVal,
            ];

            if (count($changes) >= 8) {
                break;
            }
        }

        return $changes;
    }

    private static function formatTargetLabel(?string $type, mixed $id): string
    {
        if (! $type) {
            return $id ? "Catatan #{$id}" : 'Sistem Umum';
        }

        $base = class_basename($type);
        $map = [
            'User' => 'Akun Pengguna',
            'Student' => 'Data Siswa',
            'Teacher' => 'Data Guru/PTK',
            'SchoolClass' => 'Rombel/Kelas',
            'SchoolSetting' => 'Pengaturan/Portal Sekolah',
            'Attendance' => 'Presensi Siswa',
            'AttendanceSession' => 'Sesi Presensi QR',
            'PicketSchedule' => 'Jadwal Piket',
            'LmsSubjectAttendanceLog' => 'Presensi Mapel LMS',
            'LmsSubjectAttendance' => 'Sesi Presensi Mapel LMS',
            'LmsAssignmentSubmission' => 'Pengumpulan Tugas LMS',
            'LmsAssignment' => 'Tugas LMS',
            'LmsMaterial' => 'Materi LMS',
            'LmsQuiz' => 'Kuis LMS',
            'LmsQuizAttempt' => 'Pengerjaan Kuis LMS',
            'CourseClass' => 'Kelas Mapel LMS',
            'HabitDailyLog' => 'Jurnal 7 Kebiasaan',
            'QuranTahfidzRecord' => 'Setoran Tahfidz',
            'QuranTadarusLog' => 'Tadarus Al-Quran',
            'Achievement' => 'Prestasi Siswa',
            'Violation' => 'Pelanggaran Tata Tertib',
            'GuidanceRecord' => 'Bimbingan Konseling',
            'CbtExam' => 'Ujian Online CBT',
            'CbtSession' => 'Sesi Ujian CBT',
            'CbtRoom' => 'Ruang Ujian CBT',
            'CurriculumTimetable' => 'Jadwal KBM',
            'LessonPlan' => 'Modul Ajar / RPP',
            'LearningOutcome' => 'Capaian Pembelajaran (CP)',
            'LearningObjective' => 'Tujuan Pembelajaran (TP)',
            'QuestionBank' => 'Bank Soal',
            'LibraryBook' => 'Buku Perpustakaan',
            'LibraryLoan' => 'Peminjaman Perpus',
            'Extracurricular' => 'Ekstrakurikuler',
            'AcademicYear' => 'Tahun Pelajaran',
            'SchoolBell' => 'Bel Sekolah',
            'SchoolHoliday' => 'Hari Libur Sekolah',
        ];

        $label = $map[$base] ?? $base;

        return $id ? "{$label} #{$id}" : $label;
    }

    private static function humanizeFallbackAction(string $action, ?string $module = null): string
    {
        $clean = trim(str_replace('_', ' ', strtolower($action)));
        $title = ucwords($clean);

        if ($module) {
            return "{$title} (".ucwords(str_replace('_', ' ', $module)).')';
        }

        return $title ?: 'Aktivitas Sistem';
    }

    private static function humanizeKey(string $key): string
    {
        $map = [
            'role' => 'Peran',
            'switched_to' => 'Dialihkan ke Peran',
            'active_role' => 'Peran Aktif',
            'actor_name' => 'Dieksekusi Oleh',
            'student' => 'Siswa',
            'student_name' => 'Nama Siswa',
            'assignment' => 'Judul Tugas',
            'meeting' => 'Sesi Pertemuan',
            'is_late' => 'Terlambat',
            'has_file' => 'Ada Lampiran',
            'is_completed' => 'Status Selesai',
            'habit_id' => 'ID Kebiasaan',
            'score' => 'Nilai / Skor',
            'date' => 'Tanggal',
            'status' => 'Status',
            'title' => 'Judul',
            'method' => 'Metode',
            'surah_name' => 'Surah',
            'ayat_range' => 'Ayat',
            'notes' => 'Catatan',
            'class_id' => 'ID Kelas',
            'subject' => 'Mata Pelajaran',
        ];

        return $map[$key] ?? ucwords(str_replace('_', ' ', $key));
    }

    private static function formatRole(mixed $role): ?string
    {
        if (! is_string($role) || trim($role) === '') {
            return null;
        }

        return strtoupper(str_replace('_', ' ', trim($role)));
    }

    private static function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_scalar($value)) {
            $str = trim((string) $value);

            return mb_strlen($str) > 120 ? mb_substr($str, 0, 117).'...' : $str;
        }
        if (is_array($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
            if (! is_string($encoded)) {
                return '[Data]';
            }

            return mb_strlen($encoded) > 120 ? mb_substr($encoded, 0, 117).'...' : $encoded;
        }

        return '';
    }
}
