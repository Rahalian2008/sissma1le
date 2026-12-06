<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Extracurricular;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;

class UserRoleSyncService
{
    /**
     * Definisi role kanonis sistem agar tabel `roles`, `user_has_roles`, dan Master Data selalu konsisten.
     *
     * @return array<string, array{display_name: string, description: string, level: int}>
     */
    public function canonicalRoleDefinitions(): array
    {
        return [
            'super_admin' => ['display_name' => 'Super Administrator', 'description' => 'Akses penuh seluruh modul sistem', 'level' => 1],
            'admin' => ['display_name' => 'Administrator', 'description' => 'Pengelolaan data, master, dan operasional sekolah', 'level' => 2],
            'kepala_sekolah' => ['display_name' => 'Kepala Sekolah', 'description' => 'Pengawasan eksekutif, rekapitulasi, dan monitoring', 'level' => 3],
            'pengawas_pembina' => ['display_name' => 'Pengawas Pembina', 'description' => 'Pengawas Pembina / Pendamping Satuan Pendidikan eksternal dengan akses monitoring laporan dan perkembangan SMAN 1 Lengkong (Read-Only)', 'level' => 3],
            'wakasek_kurikulum' => ['display_name' => 'Wakasek Kurikulum', 'description' => 'Akademik, pembelajaran, jadwal, dan kurikulum', 'level' => 4],
            'wakasek_kesiswaan' => ['display_name' => 'Wakasek Kesiswaan', 'description' => 'Kesiswaan, tata tertib, presensi, dan ekstrakurikuler', 'level' => 4],
            'wakasek_humas' => ['display_name' => 'Wakasek Humas', 'description' => 'Hubungan masyarakat, portal orang tua, dan kemitraan', 'level' => 4],
            'wakasek_sarpras' => ['display_name' => 'Wakasek Sarpras', 'description' => 'Sarana prasarana, perangkat IoT, dan logistik sekolah', 'level' => 4],
            'kesiswaan' => ['display_name' => 'Staf Kesiswaan', 'description' => 'Operasional pembinaan kesiswaan dan tata tertib', 'level' => 5],
            'bk' => ['display_name' => 'Guru BK (Bimbingan Konseling)', 'description' => 'Bimbingan, konseling, dan pembinaan siswa', 'level' => 5],
            'guru_bk' => ['display_name' => 'Guru Bimbingan Konseling (BK)', 'description' => 'Alias guru BK / bimbingan konseling', 'level' => 5],
            'koordinator_bk' => ['display_name' => 'Koordinator BP/BK', 'description' => 'Koordinator bimbingan dan konseling', 'level' => 5],
            'wali_kelas' => ['display_name' => 'Wali Kelas', 'description' => 'Pembina rombel, pemantauan presensi dan izin siswa binaan', 'level' => 5],
            'guru' => ['display_name' => 'Guru Mata Pelajaran', 'description' => 'Pengajar mata pelajaran, jurnal KBM, dan presensi', 'level' => 6],
            'pembina_ekstra' => ['display_name' => 'Pembina Ekstrakurikuler', 'description' => 'Pembimbing dan verifikator kegiatan ekstrakurikuler', 'level' => 6],
            'koordinator_keagamaan' => ['display_name' => 'Koordinator Keagamaan & Tahfidz', 'description' => 'Pengelola kegiatan ibadah dan setoran hafalan Qur\'an', 'level' => 6],
            'kepala_administrasi' => ['display_name' => 'Kepala Administrasi (KTU)', 'description' => 'Pimpinan tata usaha dan administrasi umum', 'level' => 5],
            'tu' => ['display_name' => 'Staf Tata Usaha', 'description' => 'Layanan tata usaha, persuratan, dan kepegawaian', 'level' => 7],
            'staff' => ['display_name' => 'Staf / Tenaga Kependidikan', 'description' => 'Tenaga administrasi dan kependidikan sekolah', 'level' => 7],
            'tenaga_administrasi' => ['display_name' => 'Tenaga Administrasi', 'description' => 'Administrasi dan layanan operasional', 'level' => 7],
            'bendahara' => ['display_name' => 'Bendahara Sekolah', 'description' => 'Pengelolaan keuangan dan administrasi kas', 'level' => 6],
            'bendahara_bosp' => ['display_name' => 'Bendahara BOSP', 'description' => 'Bendahara Bantuan Operasional Satuan Pendidikan', 'level' => 6],
            'bendahara_bopd' => ['display_name' => 'Bendahara BOPD', 'description' => 'Bendahara Bantuan Operasional Pendidikan Daerah', 'level' => 6],
            'bendahara_gaji' => ['display_name' => 'Bendahara Gaji', 'description' => 'Bendahara penggajian dan kesejahteraan pegawai', 'level' => 6],
            'pustakawan' => ['display_name' => 'Pustakawan', 'description' => 'Pengelola sirkulasi dan katalog perpustakaan digital', 'level' => 7],
            'pengelola_perpustakaan' => ['display_name' => 'Pengelola Perpustakaan', 'description' => 'Pengelola koleksi pustaka dan data pengunjung', 'level' => 7],
            'kepala_perpustakaan' => ['display_name' => 'Kepala Perpustakaan', 'description' => 'Pimpinan unit perpustakaan sekolah', 'level' => 6],
            'ta_persuratan' => ['display_name' => 'Staf Persuratan', 'description' => 'Administrasi surat masuk, surat keluar, dan disposisi', 'level' => 7],
            'ta_kepegawaian' => ['display_name' => 'Staf Kepegawaian', 'description' => 'Administrasi data PTK dan kenaikan pangkat/gaji', 'level' => 7],
            'ta_kesiswaan' => ['display_name' => 'Staf Administrasi Kesiswaan', 'description' => 'Buku induk dan administrasi peserta didik', 'level' => 7],
            'ta_sarpras' => ['display_name' => 'Staf Sarpras', 'description' => 'Inventaris barang, ruang, dan sarana prasarana', 'level' => 7],
            'operator' => ['display_name' => 'Operator Data Sekolah', 'description' => 'Pengelola sinkronisasi data dan sistem', 'level' => 6],
            'operator_dapodik' => ['display_name' => 'Operator Dapodik', 'description' => 'Pengelolaan data pokok pendidikan (Dapodik)', 'level' => 6],
            'kepala_laboratorium' => ['display_name' => 'Kepala Laboratorium', 'description' => 'Pengelola laboratorium sekolah', 'level' => 6],
            'guru_piket' => ['display_name' => 'Petugas Piket (Guru)', 'description' => 'Petugas piket harian KBM dan izin siswa', 'level' => 6],
            'tu_piket' => ['display_name' => 'Petugas Piket (TU)', 'description' => 'Petugas piket administrasi dan persuratan', 'level' => 7],
            'petugas_piket' => ['display_name' => 'Petugas Piket', 'description' => 'Petugas piket ketertiban sekolah', 'level' => 6],
            'satpam' => ['display_name' => 'Satpam / Petugas Keamanan', 'description' => 'Petugas keamanan pos gerbang, izin keluar siswa (School Pass), dan tamu sekolah', 'level' => 7],
            'security' => ['display_name' => 'Satpam / Petugas Keamanan', 'description' => 'Alias petugas keamanan pos gerbang dan tamu sekolah', 'level' => 7],
            'sekretaris_kelas' => ['display_name' => 'Sekretaris Kelas', 'description' => 'Perwakilan siswa pencatat presensi kelas harian', 'level' => 8],
            'sekretaris_ekstra' => ['display_name' => 'Sekretaris Ekstrakurikuler', 'description' => 'Pencatat presensi kegiatan ekstrakurikuler', 'level' => 8],
            'adm_web' => ['display_name' => 'Admin Web (Siswa)', 'description' => 'Akses kelola konten website sekolah terbatas pada Berita & Kabar', 'level' => 8],
            'siswa' => ['display_name' => 'Peserta Didik (Siswa)', 'description' => 'Akses presensi selfie, kartu RFID, tugas, dan portofolio', 'level' => 9],
            'orang_tua' => ['display_name' => 'Orang Tua / Wali Murid', 'description' => 'Pemantauan presensi anak, nilai, dan rekap 7 KAIH', 'level' => 9],
        ];
    }

    /**
     * Memastikan seluruh definisi role tersedia di tabel `roles`.
     *
     * @return Collection<string, Role>
     */
    public function ensureCanonicalRolesExist(): Collection
    {
        $definitions = $this->canonicalRoleDefinitions();
        $existing = Role::all()->keyBy('name');

        foreach ($definitions as $name => $meta) {
            if (! $existing->has($name)) {
                $created = Role::create([
                    'name' => $name,
                    'display_name' => $meta['display_name'],
                    'description' => $meta['description'],
                    'level' => $meta['level'],
                ]);
                $existing->put($name, $created);
            }
        }

        return $existing;
    }

    /**
     * Sinkronisasi role pengguna dengan Master Data (`teachers`, `school_classes`, `extracurriculars`, `students`)
     * serta memastikan `users.role`, `users.roles`, `user_has_roles`, dan `active_role_id` selaras.
     *
     * @param  array<string>|null  $explicitRoles
     */
    public function syncUserRolesFromMasterData(
        User $user,
        ?array $explicitRoles = null,
        ?string $explicitPrimaryRole = null,
        bool $pruneTeacherMasterRoles = false
    ): User {
        $user->loadMissing(['teacher', 'employee', 'student', 'parentProfile']);

        if (! $user->teacher && ! empty($user->nip)) {
            $matchedTeacher = Teacher::where('nip', $user->nip)->whereNull('user_id')->first();
            if ($matchedTeacher) {
                $matchedTeacher->updateQuietly(['user_id' => $user->id]);
                $user->setRelation('teacher', $matchedTeacher);
            }
        }

        $baseRoles = $explicitRoles !== null
            ? $this->normalizeRoleSlugs($explicitRoles)
            : $this->extractPersistedRoles($user);

        if ($explicitPrimaryRole !== null) {
            $normalizedPrimary = trim($explicitPrimaryRole);
            if ($normalizedPrimary !== '' && $normalizedPrimary !== 'all_roles' && ! in_array($normalizedPrimary, $baseRoles, true)) {
                array_unshift($baseRoles, $normalizedPrimary);
            }
        }

        if ($user->teacher) {
            $baseRoles = $this->applyTeacherMasterRoles($user->teacher, $baseRoles, $pruneTeacherMasterRoles);
        } elseif ($user->student && empty($baseRoles)) {
            $baseRoles[] = 'siswa';
        } elseif ($user->parentProfile && empty($baseRoles)) {
            $baseRoles[] = 'orang_tua';
        }

        $roles = $this->normalizeRoleSlugs($baseRoles);
        if (empty($roles)) {
            $fallback = $user->role && $user->role !== 'all_roles' ? $user->role : 'user';
            $roles = [$fallback];
        }

        $primaryRole = $this->resolvePrimaryRole($user, $roles, $explicitPrimaryRole);
        if (! in_array($primaryRole, $roles, true)) {
            array_unshift($roles, $primaryRole);
        }

        $roles = array_values(array_unique($roles));

        $roleMap = $this->ensureCanonicalRolesExist();
        $roleIds = [];
        foreach ($roles as $roleName) {
            if ($roleName === 'user' || $roleName === 'all_roles') {
                continue;
            }

            $roleModel = $roleMap->get($roleName);
            if (! $roleModel) {
                $roleModel = Role::firstOrCreate(
                    ['name' => $roleName],
                    [
                        'display_name' => ucwords(str_replace('_', ' ', $roleName)),
                        'description' => 'Role sistem '.ucwords(str_replace('_', ' ', $roleName)),
                        'level' => 10,
                    ]
                );
                $roleMap->put($roleName, $roleModel);
            }

            $roleIds[] = $roleModel->id;
        }

        $primaryRoleId = $roleMap->get($primaryRole)?->id ?? ($roleIds[0] ?? null);
        $activeRoleId = $user->active_role_id;
        if ($activeRoleId === null || (! empty($roleIds) && ! in_array((int) $activeRoleId, $roleIds, true))) {
            $activeRoleId = $primaryRoleId;
        }

        $user->forceFill([
            'role' => $primaryRole,
            'roles' => $roles,
            'active_role_id' => $activeRoleId,
        ])->saveQuietly();

        $user->roles()->sync($roleIds);
        $user->load(['roles', 'activeRole']);

        return $user;
    }

    /**
     * Sinkronisasi role akun user yang terhubung dengan PTK/Guru tertentu.
     */
    public function syncForTeacher(Teacher $teacher, bool $pruneUnassigned = true): void
    {
        $teacher->loadMissing('user');
        if ($teacher->user) {
            $this->syncUserRolesFromMasterData($teacher->user, null, null, $pruneUnassigned);
        }
    }

    /**
     * Tautkan data Guru/Pegawai yang belum terhubung `user_id` berdasarkan kecocokan NIP/Email.
     */
    public function linkUnlinkedMasterProfiles(): void
    {
        Teacher::whereNull('user_id')
            ->whereNotNull('nip')
            ->get()
            ->each(function (Teacher $teacher): void {
                $matchedUser = User::where('nip', $teacher->nip)
                    ->orWhere('username', $teacher->nip)
                    ->first();
                if ($matchedUser && ! Teacher::where('user_id', $matchedUser->id)->exists()) {
                    $teacher->updateQuietly(['user_id' => $matchedUser->id]);
                }
            });

        Employee::whereNull('user_id')
            ->whereNotNull('nip')
            ->get()
            ->each(function (Employee $employee): void {
                $matchedUser = User::where('nip', $employee->nip)
                    ->orWhere('username', $employee->nip)
                    ->first();
                if ($matchedUser && ! Employee::where('user_id', $matchedUser->id)->exists()) {
                    $employee->updateQuietly(['user_id' => $matchedUser->id]);
                }
            });
    }

    /**
     * Sinkronisasi seluruh role kanonis dan akun pengguna terhadap Master Data.
     *
     * @return array{roles_count: int, users_synced: int}
     */
    public function syncAll(): array
    {
        $this->linkUnlinkedMasterProfiles();
        $rolesMap = $this->ensureCanonicalRolesExist();
        $usersSynced = 0;

        User::with(['teacher', 'employee', 'student', 'parentProfile', 'roles'])
            ->chunkById(100, function (Collection $users) use (&$usersSynced): void {
                foreach ($users as $user) {
                    $this->syncUserRolesFromMasterData($user, null, null, $user->teacher !== null);
                    $usersSynced++;
                }
            });

        return [
            'roles_count' => $rolesMap->count(),
            'users_synced' => $usersSynced,
        ];
    }

    /**
     * Terapkan status Wali Kelas & Pembina Ekstrakurikuler dari Master Data pada PTK.
     *
     * @param  array<string>  $roles
     * @return array<string>
     */
    private function applyTeacherMasterRoles(Teacher $teacher, array $roles, bool $pruneUnassigned): array
    {
        $isHomeroom = SchoolClass::where('homeroom_teacher_id', $teacher->id)->exists();
        $isPembina = Extracurricular::where('teacher_id', $teacher->id)->exists()
            || $teacher->extracurriculars()->exists();

        if ($isHomeroom) {
            if (! in_array('wali_kelas', $roles, true)) {
                $roles[] = 'wali_kelas';
            }
        } elseif ($pruneUnassigned) {
            $roles = array_values(array_filter(
                $roles,
                static fn (string $role): bool => $role !== 'wali_kelas'
            ));
        }

        if ($isPembina) {
            if (! in_array('pembina_ekstra', $roles, true)) {
                $roles[] = 'pembina_ekstra';
            }
        } elseif ($pruneUnassigned) {
            $roles = array_values(array_filter(
                $roles,
                static fn (string $role): bool => $role !== 'pembina_ekstra'
            ));
        }

        $employmentType = strtolower(trim((string) ($teacher->employment_type ?? '')));
        $isGuruType = $employmentType === 'guru';
        $isSecurityType = str_contains($employmentType, 'keamanan') || str_contains($employmentType, 'satpam');
        $isTendikType = str_contains($employmentType, 'kependidikan') || str_contains($employmentType, 'administrasi');

        if (empty($roles)) {
            if ($isSecurityType) {
                $roles[] = 'satpam';
            } elseif ($isTendikType) {
                $roles[] = 'staff';
            } else {
                $roles[] = 'guru';
            }
        } elseif ($isGuruType && ! $this->hasAnyTeachingOrExecutiveRole($roles)) {
            array_unshift($roles, 'guru');
        }

        return $roles;
    }

    /**
     * Ambil daftar role tersimpan di `users` + `user_has_roles` tanpa injeksi role sementara.
     *
     * @return array<string>
     */
    private function extractPersistedRoles(User $user): array
    {
        $rawRoles = $user->getAttributes()['roles'] ?? null;
        if (is_string($rawRoles)) {
            $decoded = json_decode($rawRoles, true);
            $roles = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawRoles)) {
            $roles = $rawRoles;
        } else {
            $roles = [];
        }

        if ($user->role) {
            array_unshift($roles, $user->role);
        }

        if ($user->exists) {
            $pivotNames = $user->relationLoaded('roles')
                ? $user->getRelation('roles')->pluck('name')->all()
                : $user->roles()->pluck('name')->all();

            foreach ($pivotNames as $pivotRole) {
                $roles[] = $pivotRole;
            }
        }

        $normalized = $this->normalizeRoleSlugs($roles);

        return array_values(array_filter(
            $normalized,
            static fn (string $role): bool => $role !== 'user'
        ));
    }

    /**
     * Menentukan role utama yang paling tepat berdasarkan prioritas peran aktif.
     *
     * @param  array<string>  $roles
     */
    private function resolvePrimaryRole(User $user, array $roles, ?string $explicitPrimaryRole): string
    {
        if ($explicitPrimaryRole !== null) {
            $trimmed = trim($explicitPrimaryRole);
            if ($trimmed !== '' && $trimmed !== 'all_roles' && in_array($trimmed, $roles, true)) {
                return $trimmed;
            }
        }

        $priorityOrder = [
            'super_admin',
            'admin',
            'kepala_sekolah',
            'pengawas_pembina',
            'wakasek_kurikulum',
            'wakasek_kesiswaan',
            'wakasek_humas',
            'wakasek_sarpras',
            'kepala_administrasi',
            'koordinator_bk',
            'bk',
            'guru_bk',
            'guru',
            'wali_kelas',
            'pembina_ekstra',
            'koordinator_keagamaan',
            'kepala_laboratorium',
            'kepala_perpustakaan',
            'pengelola_perpustakaan',
            'pustakawan',
            'operator_dapodik',
            'operator',
            'bendahara_bosp',
            'bendahara_bopd',
            'bendahara_gaji',
            'bendahara',
            'kesiswaan',
            'ta_kesiswaan',
            'ta_kepegawaian',
            'ta_persuratan',
            'ta_sarpras',
            'guru_piket',
            'tu_piket',
            'petugas_piket',
            'staff',
            'tu',
            'tenaga_administrasi',
            'satpam',
            'security',
            'siswa',
            'orang_tua',
        ];

        $currentPrimary = trim((string) ($user->role ?? ''));
        if ($currentPrimary !== '' && $currentPrimary !== 'all_roles' && in_array($currentPrimary, $roles, true)) {
            return $currentPrimary;
        }

        foreach ($priorityOrder as $candidate) {
            if (in_array($candidate, $roles, true)) {
                return $candidate;
            }
        }

        return $roles[0] ?? 'user';
    }

    /**
     * Normalisasi list slug role menjadi array string unik yang bersih.
     *
     * @param  array<mixed>  $roles
     * @return array<string>
     */
    private function normalizeRoleSlugs(array $roles): array
    {
        $clean = [];
        foreach ($roles as $item) {
            $slug = null;
            if (is_string($item)) {
                $slug = trim($item);
            } elseif (is_array($item) && isset($item['name']) && is_string($item['name'])) {
                $slug = trim($item['name']);
            } elseif (is_object($item) && isset($item->name) && is_string($item->name)) {
                $slug = trim($item->name);
            }

            if ($slug !== null && $slug !== '' && $slug !== 'all_roles') {
                $clean[] = $slug;
            }
        }

        return array_values(array_unique($clean));
    }

    /**
     * Cek apakah daftar role sudah mengandung peran pendidik/pimpinan sekolah.
     *
     * @param  array<string>  $roles
     */
    private function hasAnyTeachingOrExecutiveRole(array $roles): bool
    {
        $teachingOrExec = [
            'super_admin',
            'admin',
            'kepala_sekolah',
            'pengawas_pembina',
            'wakasek_kurikulum',
            'wakasek_kesiswaan',
            'wakasek_humas',
            'wakasek_sarpras',
            'koordinator_bk',
            'bk',
            'guru_bk',
            'guru',
            'wali_kelas',
        ];

        foreach ($teachingOrExec as $role) {
            if (in_array($role, $roles, true)) {
                return true;
            }
        }

        return false;
    }
}
