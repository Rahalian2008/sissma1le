<?php

namespace App\Models;

use App\Support\RolePermissionMatrix;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'nip',
        'phone',
        'role',
        'roles',
        'avatar',
        'is_active',
        'active_role_id',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'active_role_id' => 'integer',
            'roles' => 'array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->email)) {
                $base = Str::slug($user->username ?: $user->name, '.') ?: 'user';
                $candidate = $base.'@sma1le.sch.id';
                if (static::where('email', $candidate)->exists()) {
                    $candidate = $base.'.'.time().'@sma1le.sch.id';
                }
                $user->email = $candidate;
            }
        });
    }

    /**
     * Check if user has a specific role (checks both `role` and `roles` array and pivot).
     */
    public function hasRole(string $role): bool
    {
        if ($this->role === $role) {
            return true;
        }

        // Check against raw attributes or parsed roles
        $userRoles = is_array($this->roles) ? $this->roles : (json_decode($this->roles ?? '[]', true) ?: []);
        if (in_array($role, $userRoles, true)) {
            return true;
        }

        if (in_array($role, ['guru_piket', 'petugas_piket', 'piket'], true) && $this->isScheduledPicketToday()) {
            return true;
        }

        if ($this->relationLoaded('roles')) {
            $relationRoles = $this->getRelation('roles');
            if ($relationRoles instanceof \Illuminate\Support\Collection) {
                return $relationRoles->contains(function ($r) use ($role) {
                    if (is_object($r) && isset($r->name)) {
                        return $r->name === $role;
                    }
                    if (is_array($r) && isset($r['name'])) {
                        return $r['name'] === $role;
                    }
                    if (is_string($r)) {
                        return $r === $role;
                    }

                    return false;
                });
            }
        }

        try {
            return $this->roles()->where('name', $role)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Check if user has any of the given roles.
     *
     * @param  array<string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isTu(): bool
    {
        return $this->hasAnyRole([
            'tu', 'staff', 'kepala_administrasi', 'tenaga_administrasi', 'admin', 'super_admin',
            'bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji',
            'operator', 'operator_dapodik', 'ta_kesiswaan', 'ta_kepegawaian', 'ta_sarpras', 'ta_persuratan',
            'tu_piket', 'petugas_piket',
        ]);
    }

    /**
     * Check if user has active and confirmed Two-Factor Authentication.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->two_factor_secret) && ! is_null($this->two_factor_confirmed_at);
    }

    /**
     * Get decrypted recovery codes as an array.
     *
     * @return array<string>
     */
    public function getRecoveryCodes(): array
    {
        return is_array($this->two_factor_recovery_codes) ? $this->two_factor_recovery_codes : [];
    }

    /**
     * Consume a recovery code if valid.
     */
    public function useRecoveryCode(string $code): bool
    {
        $code = strtolower(trim($code));
        $codes = $this->getRecoveryCodes();

        $index = array_search($code, $codes, true);
        if ($index !== false) {
            unset($codes[$index]);
            $this->two_factor_recovery_codes = array_values($codes);
            $this->save();

            return true;
        }

        return false;
    }

    /**
     * Get all roles combining primary `role` and `roles` array.
     *
     * @return array<string>
     */
    public function getAllRolesAttribute(): array
    {
        $rawRoles = $this->attributes['roles'] ?? null;
        if (is_array($rawRoles)) {
            $roles = $rawRoles;
        } elseif (is_string($rawRoles)) {
            $roles = json_decode($rawRoles, true) ?: [];
        } else {
            $roles = [];
        }

        // Ensure all elements in $roles are strings
        $cleanRoles = [];
        foreach ($roles as $item) {
            if (is_string($item)) {
                $cleanRoles[] = $item;
            } elseif (is_array($item) && isset($item['name']) && is_string($item['name'])) {
                $cleanRoles[] = $item['name'];
            } elseif (is_object($item) && isset($item->name) && is_string($item->name)) {
                $cleanRoles[] = $item->name;
            }
        }
        $roles = $cleanRoles;

        if ($this->role && ! in_array($this->role, $roles, true)) {
            array_unshift($roles, $this->role);
        }

        if ($this->relationLoaded('roles')) {
            $relationRoles = $this->getRelation('roles');
            if ($relationRoles) {
                foreach ($relationRoles as $r) {
                    $roleName = is_object($r) ? ($r->name ?? null) : (is_array($r) ? ($r['name'] ?? null) : (is_string($r) ? $r : null));
                    if ($roleName && is_string($roleName) && ! in_array($roleName, $roles, true)) {
                        $roles[] = $roleName;
                    }
                }
            }
        }

        if ($this->isScheduledPicketToday() && ! in_array('guru_piket', $roles, true) && ! in_array('petugas_piket', $roles, true)) {
            $roles[] = 'guru_piket';
        }

        return ! empty($roles) ? array_values(array_unique(array_filter($roles, 'is_string'))) : ['user'];
    }

    public function getAllRoleNames(): array
    {
        return $this->all_roles;
    }

    /**
     * Get all active role options available for multi-role switching.
     */
    public function getActiveRoleOptions(): array
    {
        return $this->all_roles;
    }

    /**
     * Hak akses presensi manual (Presensi Utama, Shalat Dzuhur/Jum'at, Shalat Dhuha, Keputrian).
     * Aturan: Hanya bisa dilaksanakan oleh Wakasek Kesiswaan, Wali Kelas pada kelasnya,
     * dan Sekretaris Kelas pada kelasnya (serta Admin/Super Admin).
     */
    public function canRecordAttendanceManual(?int $classId = null): bool
    {
        // Admin & Super Admin selalu memiliki akses administratif penuh
        if ($this->hasAnyRole(['admin', 'super_admin'])) {
            return true;
        }

        // 1. Wakasek Kesiswaan / Staf Kesiswaan berwenang untuk seluruh kelas
        if ($this->hasAnyRole(['wakasek_kesiswaan', 'kesiswaan'])) {
            return true;
        }

        // 2. Wali Kelas hanya untuk kelas binaannya sendiri
        if ($this->hasRole('wali_kelas')) {
            if ($classId === null) {
                return true;
            }

            $homeroomClassId = $this->teacher?->homeroomClass?->id;
            if (! $homeroomClassId) {
                return false;
            }

            return (int) $homeroomClassId === (int) $classId;
        }

        // 3. Sekretaris Kelas hanya untuk kelasnya sendiri
        if ($this->hasRole('sekretaris_kelas')) {
            if ($classId === null) {
                return true;
            }

            $studentClassId = $this->student?->class_id;
            if (! $studentClassId) {
                return false;
            }

            return (int) $studentClassId === (int) $classId;
        }

        return false;
    }

    /**
     * Hak akses presensi manual ekstrakurikuler.
     * Aturan: Hanya bisa dilaksanakan oleh Wakasek Kesiswaan, Pembina Ekstrakurikuler,
     * dan Sekretaris Ekstrakurikuler (serta Admin/Super Admin).
     */
    public function canRecordExtracurricularManual(?int $extracurricularId = null): bool
    {
        if ($this->hasAnyRole(['admin', 'super_admin', 'wakasek_kesiswaan', 'kesiswaan'])) {
            return true;
        }

        if ($this->hasRole('pembina_ekstra')) {
            if ($extracurricularId !== null && $this->teacher) {
                $extra = Extracurricular::find($extracurricularId);
                if ($extra && $extra->all_teachers->isNotEmpty()) {
                    return $extra->all_teachers->contains('id', $this->teacher->id);
                }
            }

            return true;
        }

        if ($this->hasRole('sekretaris_ekstra')) {
            if ($extracurricularId !== null && $this->student) {
                return $this->isExtracurricularSecretary($extracurricularId)
                    || $this->isExtracurricularMember($extracurricularId);
            }

            return true;
        }

        return false;
    }

    public function canManageSchoolPermits(): bool
    {
        return $this->hasAnyRole([
            'admin', 'super_admin', 'guru', 'wali_kelas', 'kesiswaan', 'kepala_sekolah',
            'staff', 'tu', 'guru_piket', 'tu_piket', 'petugas_piket', 'piket', 'ta_kesiswaan',
            'kepala_administrasi', 'security', 'satpam',
        ]) || $this->isScheduledPicketToday();
    }

    public function isSatpam(): bool
    {
        return $this->hasAnyRole(['satpam', 'security'])
            || in_array($this->role, ['satpam', 'security'], true)
            || ($this->teacher && (
                str_contains(strtolower($this->teacher->position ?? ''), 'satpam') ||
                str_contains(strtolower($this->teacher->position ?? ''), 'keamanan') ||
                str_contains(strtolower($this->teacher->employment_status ?? ''), 'satpam') ||
                str_contains(strtolower($this->teacher->employment_status ?? ''), 'keamanan')
            ));
    }

    /**
     * Cek apakah user sedang terjadwal piket hari ini berdasarkan jadwal piket sekolah
     */
    public function isScheduledPicketToday(): bool
    {
        $rawRoles = $this->attributes['roles'] ?? null;
        $userRoles = is_array($rawRoles) ? $rawRoles : (json_decode($rawRoles ?? '[]', true) ?: []);
        $directRoles = array_unique(array_filter([$this->role, ...$userRoles]));

        if (! empty(array_intersect($directRoles, ['guru_piket', 'tu_piket', 'petugas_piket', 'piket']))) {
            return true;
        }

        try {
            if (! Schema::hasTable('picket_schedules')) {
                return false;
            }

            $today = Carbon::now('Asia/Jakarta');
            $dayName = PicketSchedule::indonesianDayName($today);

            return PicketSchedule::active()
                ->where('day_name', $dayName)
                ->where(function ($q) {
                    $q->where('user_id', $this->id);
                    if ($this->teacher_id) {
                        $q->orWhere('teacher_id', $this->teacher_id);
                    }
                    if ($this->relationLoaded('teacher') && $this->teacher) {
                        $q->orWhere('teacher_id', $this->teacher->id);
                    } elseif (method_exists($this, 'teacher') && $this->teacher()->exists()) {
                        $q->orWhere('teacher_id', $this->teacher->id);
                    }
                })
                ->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Get the active role for current user session or primary fallback.
     */
    public function getActiveRoleAttribute(): string
    {
        $sessionRole = session('active_role');
        if ($sessionRole === 'all_roles') {
            return 'all_roles';
        }

        if ($sessionRole && ($this->hasRole($sessionRole) || $this->hasAnyRole(['super_admin', 'admin']))) {
            return $sessionRole;
        }

        if ($this->active_role_id) {
            try {
                $roleModel = Role::find($this->active_role_id);
                if ($roleModel && ($this->hasRole($roleModel->name) || $this->hasAnyRole(['super_admin', 'admin']))) {
                    return $roleModel->name;
                }
            } catch (\Throwable) {
                // Ignore fallback
            }
        }

        return $this->role ?: ($this->all_roles[0] ?? 'user');
    }

    public function switchActiveRole(string|int $role): bool
    {
        if ($role === 'all_roles') {
            session(['active_role' => 'all_roles']);

            return true;
        }

        if (is_numeric($role)) {
            $roleModel = Role::find($role);
            $roleName = $roleModel?->name;
        } else {
            $roleName = $role;
            $roleModel = Role::where('name', $roleName)->first();
        }

        if (! $roleName || (! $this->hasRole($roleName) && ! $this->hasAnyRole(['super_admin', 'admin']))) {
            return false;
        }

        session(['active_role' => $roleName]);
        if ($roleModel) {
            $this->updateQuietly(['active_role_id' => $roleModel->id]);
        }

        return true;
    }

    /**
     * Check if the given menu or feature is accessible in the user's currently active role.
     */
    public function canAccessInActiveRole(string $menuKey): bool
    {
        return RolePermissionMatrix::canAccess($this, $menuKey, $this->active_role);
    }

    public function canManageTahfidz(): bool
    {
        return $this->hasAnyRole(['admin', 'super_admin', 'guru', 'wali_kelas', 'koordinator_keagamaan', 'kepala_sekolah']);
    }

    /**
     * Hak akses melihat Laporan Monitoring Tadarus Al-Qur'an Warga Sekolah (mengikuti peran aktif).
     */
    public function canViewTadarusLeadershipReport(): bool
    {
        $active = $this->active_role;
        $allowed = [
            'admin', 'super_admin', 'kepala_sekolah', 'pengawas_pembina', 'koordinator_keagamaan',
            'wakasek_kesiswaan', 'kesiswaan', 'wakasek_kurikulum', 'kurikulum',
            'wakasek_humas', 'wakasek_sarpras', 'kepala_administrasi', 'wali_kelas',
        ];

        if ($active === 'all_roles') {
            return $this->hasAnyRole($allowed) || in_array($this->role, $allowed, true);
        }

        return in_array($active, $allowed, true);
    }

    /**
     * Memeriksa apakah pengguna aktif berperan sebagai Pengawas Pembina (Eksternal Read-Only).
     */
    public function isPengawasPembina(): bool
    {
        $active = strtolower((string) $this->active_role);
        if ($active === 'pengawas_pembina') {
            return true;
        }

        if ($active === 'all_roles' || $active === '') {
            return ($this->hasRole('pengawas_pembina') || strtolower((string) $this->role) === 'pengawas_pembina')
                && ! $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'guru', 'wali_kelas', 'tu', 'staff']);
        }

        return false;
    }

    /**
     * Cek apakah pengguna memakai salah satu peran yang diizinkan (menghormati active_role).
     *
     * @param  array<int, string>  $allowedRoles
     */
    protected function matchesActiveAuditRoles(array $allowedRoles): bool
    {
        $active = strtolower((string) $this->active_role);

        if ($active === 'all_roles') {
            return $this->hasAnyRole($allowedRoles)
                || in_array(strtolower((string) $this->role), $allowedRoles, true);
        }

        return in_array($active, $allowedRoles, true);
    }

    /**
     * Hak akses audit Tadarus Al-Qur'an untuk log Guru dan Tenaga Kependidikan (TU):
     * hanya Kepala Sekolah (serta admin/super_admin sistem).
     */
    public function canAuditTeacherAndTuTadarus(): bool
    {
        if ($this->isPengawasPembina()) {
            return false;
        }

        return $this->matchesActiveAuditRoles([
            'admin',
            'super_admin',
            'kepala_sekolah',
        ]);
    }

    /**
     * Hak akses audit Tadarus Al-Qur'an untuk seluruh siswa (lintas semua kelas):
     * Koordinator Keagamaan, Wakasek Kurikulum, Humas, Sarpras, Kesiswaan, Kepala Sekolah, dan Admin.
     */
    public function canAuditAllStudentTadarus(): bool
    {
        if ($this->isPengawasPembina()) {
            return false;
        }

        return $this->matchesActiveAuditRoles([
            'admin',
            'super_admin',
            'kepala_sekolah',
            'koordinator_keagamaan',
            'wakasek_kesiswaan',
            'kesiswaan',
            'wakasek_kurikulum',
            'kurikulum',
            'wakasek_humas',
            'humas',
            'wakasek_sarpras',
            'sarpras',
        ]);
    }

    /**
     * Hak akses audit penuh (Setujui / Tandai Anomali / Tolak) untuk seluruh unsur warga sekolah
     * termasuk siswa, guru, dan tenaga kependidikan (TU).
     */
    public function canAuditAllTadarus(): bool
    {
        return $this->canAuditTeacherAndTuTadarus();
    }

    /**
     * Cek apakah pengguna berhak memvalidasi (Setujui / Anomali / Tolak) suatu log tadarus:
     * - Siswa: Koordinator Keagamaan, 4 Wakasek (Kurikulum/Humas/Sarpras/Kesiswaan), Kepala Sekolah,
     *   Admin secara keseluruhan, atau Wali Kelas khusus untuk siswa kelas binaannya.
     * - Guru & TU: Hanya Kepala Sekolah (dan Admin/Super Admin sistem).
     */
    public function canAuditTadarusLog(QuranTadarusLog $log): bool
    {
        if ($this->isPengawasPembina()) {
            return false;
        }

        if ($log->participant_group === QuranTadarusLog::GROUP_SISWA) {
            if ($this->canAuditAllStudentTadarus()) {
                return true;
            }

            if ($this->matchesActiveAuditRoles(['wali_kelas'])) {
                $classIds = $this->getHomeroomClasses()->pluck('id')->all();

                return in_array((int) $log->school_class_id, $classIds, true);
            }

            return false;
        }

        return $this->canAuditTeacherAndTuTadarus();
    }

    public function isExtracurricularMember(): bool
    {
        return $this->hasAnyRole(['pembina_ekstra', 'sekretaris_ekstra', 'admin', 'super_admin']);
    }

    public function isTenagaAdministrasi(): bool
    {
        return $this->hasAnyRole(['tu', 'staff', 'kepala_administrasi', 'tenaga_administrasi', 'admin', 'super_admin']);
    }

    public function canManageLibrary(): bool
    {
        return $this->hasAnyRole(['admin', 'super_admin', 'kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan']);
    }

    /**
     * Daftar tab lengkap pada modul Kelola Konten Website Sekolah.
     *
     * @var array<int, string>
     */
    public const WEBSITE_CONTENT_ALL_TABS = [
        'news', 'hero', 'running_text', 'headmaster', 'vision', 'media', 'agendas', 'facilities', 'staff',
    ];

    /**
     * Kelompok peran dengan akses penuh seluruh fitur Kelola Konten Website.
     *
     * @var array<int, string>
     */
    public const WEBSITE_CONTENT_FULL_ROLES = [
        'admin', 'super_admin', 'kepala_sekolah',
    ];

    /**
     * Kelompok peran manajemen, koordinator, pembina, dan BK dengan akses Berita & Agenda pada Kelola Konten Website.
     *
     * @var array<int, string>
     */
    public const WEBSITE_CONTENT_NEWS_AGENDA_ROLES = [
        'wakasek_kesiswaan', 'kesiswaan',
        'wakasek_humas', 'humas',
        'wakasek_sarpras', 'sarpras',
        'wakasek_kurikulum', 'kurikulum',
        'koordinator_bk', 'bk', 'guru_bk', 'konselor',
        'koordinator_keagamaan',
        'pembina_ekstra',
    ];

    /**
     * Kelompok Guru umum, Staf TU, dan Adm Web siswa dengan akses Berita saja.
     *
     * @var array<int, string>
     */
    public const WEBSITE_CONTENT_NEWS_ONLY_ROLES = [
        'guru', 'wali_kelas', 'guru_piket', 'petugas_piket', 'piket',
        'tu', 'staff', 'tenaga_administrasi', 'kepala_administrasi',
        'bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji',
        'operator', 'operator_dapodik',
        'ta_kesiswaan', 'ta_kepegawaian', 'ta_sarpras', 'ta_persuratan', 'tu_piket',
        'kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan', 'kepala_laboratorium',
        'adm_web',
    ];

    public function canManageWebsiteContent(): bool
    {
        return ! empty($this->allowedWebsiteContentTabs());
    }

    public function canAccessSchoolBell(): bool
    {
        if ($this->hasAnyRole(['admin', 'super_admin', 'kepala_sekolah']) || in_array($this->role, ['admin', 'super_admin', 'kepala_sekolah'], true)) {
            return true;
        }

        $active = $this->active_role;
        $rolesToCheck = ($active === 'all_roles') ? $this->all_roles : array_unique(array_filter([$active, $this->role]));

        $allowedRoles = [
            'admin', 'super_admin', 'kepala_sekolah',
            'wakasek_kesiswaan', 'kesiswaan',
            'wakasek_kurikulum', 'kurikulum',
            'wakasek_sarpras', 'sarpras',
            'tu_piket', 'guru_piket', 'petugas_piket',
        ];

        return ! empty(array_intersect($rolesToCheck, $allowedRoles)) || $this->hasAnyRole($allowedRoles);
    }

    /**
     * Mengambil daftar tab kelola konten website yang boleh diakses pengguna sesuai peran aktif/otoritasnya:
     * - Kepala Sekolah / Admin / Super Admin: seluruh fitur.
     * - Wakasek (Kurikulum, Kesiswaan, Humas, Sarpras), Koordinator BK, Guru BK, Koordinator Keagamaan, & Pembina Ekstrakurikuler: Berita & Agenda.
     * - Guru umum, Wali Kelas, Staf Tata Usaha & Adm Web: Berita saja.
     * - Pengawas Pembina, Siswa, Orang Tua, Satpam: tidak berwenang (read-only/publik).
     *
     * @return array<string>
     */
    public function allowedWebsiteContentTabs(): array
    {
        $active = strtolower((string) $this->active_role);

        // Role pengawas pembina dan peran non-pengelola selalu ditolak (bersifat monitoring)
        if (in_array($active, ['pengawas_pembina', 'siswa', 'orang_tua', 'satpam', 'security'], true)) {
            return [];
        }

        $rolesToCheck = ($active === 'all_roles' || $active === '')
            ? array_map(static fn ($r) => strtolower((string) $r), $this->all_roles)
            : [$active];

        // Jika masih memiliki privilege admin/super_admin murni pada all_roles
        if ($active === 'all_roles' && $this->hasAnyRole(['admin', 'super_admin'])) {
            return self::WEBSITE_CONTENT_ALL_TABS;
        }

        if (! empty(array_intersect($rolesToCheck, self::WEBSITE_CONTENT_FULL_ROLES))) {
            return self::WEBSITE_CONTENT_ALL_TABS;
        }

        $tabs = [];

        if (! empty(array_intersect($rolesToCheck, self::WEBSITE_CONTENT_NEWS_AGENDA_ROLES))) {
            $tabs = array_merge($tabs, ['news', 'agendas']);
        }

        if (! empty(array_intersect($rolesToCheck, self::WEBSITE_CONTENT_NEWS_ONLY_ROLES))) {
            $tabs = array_merge($tabs, ['news']);
        }

        if (empty($tabs)) {
            return [];
        }

        return array_values(array_intersect(self::WEBSITE_CONTENT_ALL_TABS, array_unique($tabs)));
    }

    public function canAccessWebsiteContentTab(string $tab): bool
    {
        return in_array($tab, $this->allowedWebsiteContentTabs(), true);
    }

    public function canAccessTuModule(): bool
    {
        return RolePermissionMatrix::canAccess($this, 'tu', $this->active_role);
    }

    /**
     * Hak akses granular ke 5 sub-modul Tata Usaha (Kesiswaan, Kepegawaian, Persuratan, Sarpras, Keuangan).
     */
    public function canAccessTuSubmodule(string $submodule): bool
    {
        return RolePermissionMatrix::canAccessTuSubmodule($this, $submodule, $this->active_role);
    }

    public function isKurikulumAdmin(): bool
    {
        $active = $this->active_role;
        if (in_array($active, ['wakasek_kurikulum', 'kurikulum', 'admin', 'super_admin', 'all_roles'], true)) {
            return true;
        }

        return $this->hasAnyRole(['wakasek_kurikulum', 'kurikulum', 'admin', 'super_admin'])
            || in_array($this->role, ['wakasek_kurikulum', 'kurikulum', 'admin', 'super_admin'], true);
    }

    public function isKesiswaanAdmin(): bool
    {
        $active = $this->active_role;
        if (in_array($active, ['wakasek_kesiswaan', 'kesiswaan', 'admin', 'super_admin'], true)) {
            return true;
        }

        return $this->hasAnyRole(['wakasek_kesiswaan', 'kesiswaan', 'admin', 'super_admin'])
            || in_array($this->role, ['wakasek_kesiswaan', 'kesiswaan', 'admin', 'super_admin'], true);
    }

    public function isBkAdmin(): bool
    {
        $active = $this->active_role;
        $allowedBkRoles = ['koordinator_bk', 'guru_bk', 'bk', 'kepala_sekolah', 'admin', 'super_admin'];
        if (in_array($active, $allowedBkRoles, true)) {
            return true;
        }

        if ($active === 'all_roles') {
            return $this->hasAnyRole($allowedBkRoles);
        }

        return false;
    }

    /**
     * Memiliki hak akses penuh ke seluruh fitur Aplikasi Bimbingan Konseling (BK).
     * Sesuai ketentuan: Koordinator BK, Guru BK, Kepala Sekolah, Admin, dan Super Admin (Administrator).
     */
    public function hasFullBkAccess(): bool
    {
        $active = $this->active_role;
        $allowedBkRoles = ['koordinator_bk', 'guru_bk', 'bk', 'kepala_sekolah', 'admin', 'super_admin'];
        if (in_array($active, $allowedBkRoles, true)) {
            return true;
        }

        if ($active === 'all_roles') {
            return $this->hasAnyRole($allowedBkRoles);
        }

        if ($this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah']) && in_array($active, ['super_admin', 'admin', 'kepala_sekolah'], true)) {
            return true;
        }

        return false;
    }

    public function canManageBk(): bool
    {
        return $this->hasFullBkAccess();
    }

    /**
     * Hak menghapus / mereset rekaman BK sensitif (khusus Tim BK & Administrator).
     */
    public function canDeleteBkRecords(): bool
    {
        $active = $this->active_role;
        $allowedRoles = ['koordinator_bk', 'guru_bk', 'bk', 'admin', 'super_admin'];

        if (in_array($active, $allowedRoles, true)) {
            return true;
        }

        if ($active === 'all_roles') {
            return $this->hasAnyRole($allowedRoles);
        }

        return $this->hasAnyRole(['super_admin', 'admin'])
            && in_array($active, ['super_admin', 'admin'], true);
    }

    /**
     * Memeriksa apakah pengguna mengakses modul BK dalam mode pemantau baca-saja (mis. Wakasek Kesiswaan / Wali Kelas).
     */
    public function isBkReadOnlyViewer(): bool
    {
        return ! $this->canManageBk()
            && ! $this->isStudent()
            && $this->canAccessInActiveRole('bk');
    }

    /**
     * Menentukan apakah tampilan BK pengguna dibatasi khusus pada kelas perwaliannya.
     */
    public function isBkHomeroomScoped(): bool
    {
        $active = $this->active_role;
        $fullViewRoles = [
            'admin', 'super_admin', 'koordinator_bk', 'guru_bk',
            'bk', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan',
        ];

        if (in_array($active, $fullViewRoles, true)) {
            return false;
        }

        if ($active === 'wali_kelas') {
            return true;
        }

        if ($active === 'all_roles' && $this->hasAnyRole($fullViewRoles)) {
            return false;
        }

        return $this->hasRole('wali_kelas') && ! $this->hasAnyRole($fullViewRoles);
    }

    public function isLibraryAdmin(): bool
    {
        $active = $this->active_role;
        if (in_array($active, ['kepala_perpustakaan', 'admin', 'super_admin', 'all_roles'], true)) {
            return true;
        }

        return $this->hasAnyRole(['kepala_perpustakaan', 'admin', 'super_admin'])
            || in_array($this->role, ['kepala_perpustakaan', 'admin', 'super_admin'], true);
    }

    public function canManageExtracurricular(): bool
    {
        return $this->hasAnyRole(['admin', 'super_admin', 'pembina_ekstra', 'kesiswaan', 'wakasek_kesiswaan']);
    }

    public function canManageElections(): bool
    {
        return $this->hasAnyRole([
            'admin', 'super_admin', 'kepala_sekolah',
            'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan', 'pembina_ekstra',
        ]) || in_array($this->role, [
            'admin', 'super_admin', 'kepala_sekolah',
            'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan', 'pembina_ekstra',
        ], true);
    }

    public function isExtracurricularSecretary(): bool
    {
        return $this->hasAnyRole(['sekretaris_ekstra', 'sekretaris_kelas', 'admin', 'super_admin']);
    }

    public function isWakasek(): bool
    {
        return $this->hasAnyRole(['wakasek_kurikulum', 'wakasek_kesiswaan', 'wakasek_humas', 'wakasek_sarpras', 'admin', 'super_admin']);
    }

    public function isLibrarian(): bool
    {
        return $this->hasAnyRole(['kepala_perpustakaan', 'pengelola_perpustakaan', 'pustakawan', 'admin', 'super_admin']);
    }

    public function isOperator(): bool
    {
        return $this->hasAnyRole(['operator_dapodik', 'operator', 'admin', 'super_admin']);
    }

    public function isWakasekKurikulum(): bool
    {
        return $this->hasAnyRole(['wakasek_kurikulum', 'kurikulum', 'admin', 'super_admin']);
    }

    public function isCurriculumAdmin(): bool
    {
        return $this->hasAnyRole(['wakasek_kurikulum', 'kurikulum', 'admin', 'super_admin']);
    }

    public function isWakasekKesiswaan(): bool
    {
        return $this->hasAnyRole(['wakasek_kesiswaan', 'kesiswaan', 'admin', 'super_admin']);
    }

    public function isWakasekSarpras(): bool
    {
        return $this->hasAnyRole(['wakasek_sarpras', 'ta_sarpras', 'admin', 'super_admin']);
    }

    public function isWakasekHumas(): bool
    {
        return $this->hasAnyRole(['wakasek_humas', 'admin', 'super_admin']);
    }

    public function isKepalaLaboratorium(): bool
    {
        return $this->hasAnyRole(['kepala_laboratorium', 'admin', 'super_admin']);
    }

    public function isKepalaPerpustakaan(): bool
    {
        return $this->hasAnyRole(['kepala_perpustakaan', 'admin', 'super_admin']);
    }

    public function isPengelolaPerpustakaan(): bool
    {
        return $this->hasAnyRole(['pengelola_perpustakaan', 'pustakawan', 'admin', 'super_admin']);
    }

    public function isKoordinatorBk(): bool
    {
        return $this->hasAnyRole(['koordinator_bk', 'admin', 'super_admin']);
    }

    public function isKoordinatorKeagamaan(): bool
    {
        return $this->hasAnyRole(['koordinator_keagamaan', 'admin', 'super_admin']);
    }

    public function isPembinaEkstra(): bool
    {
        return $this->hasAnyRole(['pembina_ekstra', 'admin', 'super_admin']);
    }

    public function isGuruPiket(): bool
    {
        return $this->hasAnyRole(['guru_piket', 'petugas_piket', 'piket', 'admin', 'super_admin']) || $this->isScheduledPicketToday();
    }

    public function isTuPiket(): bool
    {
        return $this->hasAnyRole(['tu_piket', 'petugas_piket', 'piket', 'admin', 'super_admin']);
    }

    public function isPiket(): bool
    {
        return $this->hasAnyRole(['guru_piket', 'tu_piket', 'petugas_piket', 'piket', 'admin', 'super_admin']) || $this->isScheduledPicketToday();
    }

    public function isKepalaAdministrasi(): bool
    {
        return $this->hasAnyRole(['kepala_administrasi', 'admin', 'super_admin']);
    }

    public function isBendahara(): bool
    {
        return $this->hasAnyRole(['bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'admin', 'super_admin']);
    }

    public function isBendaharaBosp(): bool
    {
        return $this->hasAnyRole(['bendahara_bosp', 'bendahara', 'admin', 'super_admin']);
    }

    public function isBendaharaBopd(): bool
    {
        return $this->hasAnyRole(['bendahara_bopd', 'bendahara', 'admin', 'super_admin']);
    }

    public function isBendaharaGaji(): bool
    {
        return $this->hasAnyRole(['bendahara_gaji', 'bendahara', 'admin', 'super_admin']);
    }

    public function isOperatorDapodik(): bool
    {
        return $this->hasAnyRole(['operator_dapodik', 'operator', 'admin', 'super_admin']);
    }

    public function isTaKesiswaan(): bool
    {
        return $this->hasAnyRole(['ta_kesiswaan', 'admin', 'super_admin']);
    }

    public function isTaKepegawaian(): bool
    {
        return $this->hasAnyRole(['ta_kepegawaian', 'admin', 'super_admin']);
    }

    public function isTaSarpras(): bool
    {
        return $this->hasAnyRole(['ta_sarpras', 'admin', 'super_admin']);
    }

    public function isTaPersuratan(): bool
    {
        return $this->hasAnyRole(['ta_persuratan', 'admin', 'super_admin']);
    }

    public function isStudentOrParent(): bool
    {
        return $this->hasAnyRole(['siswa', 'orang_tua']);
    }

    public function isHomeroomTeacher(): bool
    {
        return $this->hasRole('wali_kelas');
    }

    public function isCounselorTeacher(): bool
    {
        return $this->hasAnyRole(['bk', 'koordinator_bk']);
    }

    public function canEditLmsWeights(): bool
    {
        return $this->hasAnyRole(['admin', 'super_admin', 'wakasek_kurikulum', 'kurikulum', 'guru']);
    }

    /**
     * Get homeroom classes for this teacher/user.
     */
    public function getHomeroomClasses(): Collection
    {
        $teacher = $this->teacher ?? Teacher::where('user_id', $this->id)->first();
        if (! $teacher) {
            return SchoolClass::whereRaw('1 = 0')->get();
        }

        return SchoolClass::where('homeroom_teacher_id', $teacher->id)->get();
    }

    /**
     * Get primary homeroom class.
     */
    public function getHomeroomClass(): ?SchoolClass
    {
        return $this->getHomeroomClasses()->first();
    }

    public function libraryMember(): HasOne
    {
        return $this->hasOne(LibraryMember::class, 'user_id');
    }

    public function getOrCreateLibraryMember(): ?LibraryMember
    {
        $existing = LibraryMember::where('user_id', $this->id)->first();
        if ($existing) {
            return $existing;
        }

        $student = $this->student ?? Student::where('user_id', $this->id)->first();
        $teacher = $this->teacher ?? Teacher::where('user_id', $this->id)->first();

        $type = 'umum';
        $studentId = null;
        $teacherId = null;
        $idNumber = $this->username ?: (string) $this->id;

        if ($student) {
            $type = 'siswa';
            $studentId = $student->id;
            $idNumber = $student->nisn ?: ($student->nis ?: $idNumber);
        } elseif ($teacher) {
            $type = 'guru';
            $teacherId = $teacher->id;
            $idNumber = $teacher->nip ?: $idNumber;
        } elseif ($this->hasAnyRole(['pustakawan', 'pengelola_perpustakaan', 'kepala_perpustakaan', 'tu', 'staff'])) {
            $type = 'staf';
        }

        $code = LibraryMember::generateUniqueCode($type, $studentId ?: ($teacherId ?: $this->id));

        return LibraryMember::create([
            'member_code' => $code,
            'member_type' => $type,
            'user_id' => $this->id,
            'student_id' => $studentId,
            'teacher_id' => $teacherId,
            'name' => $this->name,
            'identity_number' => $idNumber,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $student?->address ?: ($teacher?->address ?: 'SMA Negeri 1 Lengkong'),
            'joined_at' => now()->toDateString(),
            'is_active' => true,
        ]);
    }

    // Role checks
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['admin', 'super_admin']);
    }

    public function isPrincipal(): bool
    {
        return $this->hasRole('kepala_sekolah');
    }

    public function isKepalaSekolah(): bool
    {
        return $this->hasRole('kepala_sekolah');
    }

    public function isTeacher(): bool
    {
        return $this->hasAnyRole(['guru', 'wali_kelas', 'kepala_sekolah', 'admin', 'super_admin', 'wakasek_kesiswaan', 'wakasek_kurikulum', 'wakasek_humas', 'wakasek_sarpras', 'pembina_ekstra', 'bk', 'koordinator_keagamaan']);
    }

    public function isHomeroom(): bool
    {
        return $this->hasRole('wali_kelas');
    }

    public function isCounselor(): bool
    {
        return $this->hasAnyRole(['bk', 'guru_bk', 'konselor', 'admin', 'super_admin']);
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->isAdmin() || $this->hasAnyRole(['super_admin', 'admin'])) {
            return true;
        }

        // Rule 6: Tenaga Pendidik tidak memiliki akses ke modul Adm Ketatausahaan
        if ($this->role === 'guru' && in_array($module, ['kepegawaian', 'persuratan', 'tamu', 'sarpras', 'keuangan', 'tu'], true)) {
            return false;
        }

        return match ($module) {
            'kesiswaan' => $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'kesiswaan', 'ta_kesiswaan', 'wali_kelas', 'guru', 'tu', 'staff', 'kepala_administrasi', 'pembina_ekstra', 'guru_piket', 'tu_piket', 'petugas_piket', 'siswa', 'orang_tua']),
            'kepegawaian' => $this->canAccessTuModule() && $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'kepala_administrasi', 'tu', 'ta_kepegawaian', 'staff', 'operator_dapodik']),
            'persuratan', 'tamu' => $this->canAccessTuModule() && $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'kepala_administrasi', 'tu', 'ta_persuratan', 'staff', 'tu_piket']),
            'sarpras' => $this->canAccessTuModule() && $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_sarpras', 'kepala_administrasi', 'tu', 'ta_sarpras', 'staff', 'kepala_laboratorium']),
            'keuangan' => $this->canAccessTuModule() && $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'bendahara', 'bendahara_bosp', 'bendahara_bopd', 'bendahara_gaji', 'kepala_administrasi']),
            'bk' => $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kesiswaan', 'bk', 'guru_bk', 'konselor', 'koordinator_bk', 'wali_kelas', 'kesiswaan']),
            'perpustakaan' => $this->canManageLibrary(),
            'kurikulum' => $this->hasAnyRole(['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kurikulum', 'kurikulum', 'guru', 'wali_kelas']),
            'piket' => $this->hasAnyRole(['super_admin', 'admin', 'guru_piket', 'tu_piket', 'petugas_piket', 'wali_kelas', 'kepala_sekolah', 'kepala_administrasi']),
            'tu' => $this->canAccessTuModule(),
            default => true,
        };
    }

    public function isStudentAffairs(): bool
    {
        return $this->hasAnyRole(['kesiswaan', 'wakasek_kesiswaan']);
    }

    public function isStudent(): bool
    {
        return $this->hasRole('siswa') && ! $this->hasAnyRole(['admin', 'super_admin', 'pengawas_pembina', 'guru', 'wali_kelas', 'kepala_sekolah', 'bk', 'kesiswaan', 'wakasek_kesiswaan', 'wakasek_kurikulum', 'wakasek_humas', 'wakasek_sarpras', 'tu', 'staff']);
    }

    /**
     * Memeriksa apakah user merupakan siswa dan duduk di tingkat Kelas X (Fase E).
     */
    public function isGradeXStudent(): bool
    {
        if (! $this->isStudent()) {
            return false;
        }

        $student = $this->student ?? Student::where('user_id', $this->id)->first();

        return $student ? $student->isGradeX() : false;
    }

    public function isParent(): bool
    {
        return $this->hasRole('orang_tua');
    }

    // Relations
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_has_roles');
    }

    public function activeRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'active_role_id');
    }

    public function activeRoleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'active_role_id');
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentGuardian::class);
    }

    public function systemNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function quranTadarusLogs(): HasMany
    {
        return $this->hasMany(QuranTadarusLog::class);
    }

    public function lastLoginAudit(): HasOne
    {
        return $this->hasOne(AuditLog::class)->ofMany([
            'id' => 'max',
        ], function ($query) {
            $query->whereIn('action', AuditLog::LOGIN_ACTIONS);
        });
    }

    public function lastActivityAudit(): HasOne
    {
        return $this->hasOne(AuditLog::class)->latestOfMany();
    }

    public function lastSystemActionAudit(): HasOne
    {
        return $this->hasOne(AuditLog::class)->ofMany([
            'id' => 'max',
        ], function ($query) {
            $query->whereNotIn('action', AuditLog::SESSION_BOUNDARY_ACTIONS);
        });
    }

    public function getOfficialName(): string
    {
        if ($this->employee) {
            $name = $this->employee->name;
            if ($this->employee->title_prefix) {
                $name = $this->employee->title_prefix.' '.$name;
            }
            if ($this->employee->title_suffix) {
                $name = $name.', '.$this->employee->title_suffix;
            }

            return $name;
        }

        if ($this->teacher) {
            $name = $this->teacher->name;
            if ($this->teacher->title) {
                $name = $name.', '.$this->teacher->title;
            }

            return $name;
        }

        return $this->name ?? 'Petugas';
    }

    public function getOfficialNip(): ?string
    {
        return $this->employee?->nip ?? $this->teacher?->nip ?? $this->nip ?? '-';
    }

    public function getRoleTitleFor(string $role): string
    {
        return RolePermissionMatrix::getRoleTitle($role, $this);
    }

    public function getRoleDisplayName(): string
    {
        return $this->getRoleTitleFor($this->active_role);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->systemNotifications()->where('is_read', false)->count();
    }
}
