<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Role;
use App\Models\SchoolSetting;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class StaffMasterService
{
    /**
     * Daftar Resmi Staf Tata Usaha (Tenaga Kependidikan) SMAN 1 Lengkong - 9 Orang
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getTuStaffList(): array
    {
        return [
            [
                'nip' => '198112282025211059',
                'name' => 'Rachmat Sugiarto, A.Md.',
                'gender' => 'L',
                'email' => 'rachmatsugiarto@sman1lengkong.sch.id',
                'phone' => '085721110059',
                'role' => 'kepala_administrasi',
                'roles' => ['kepala_administrasi', 'operator_dapodik', 'ta_kepegawaian', 'staff'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Kepala Urusan Tata Usaha (Kaur TU)',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Kepala Urusan Tata Usaha, Operator Dapodik & Staf Kepegawaian',
                'education_level' => 'D3',
                'education_institution' => 'Universitas / Politeknik',
                'education_major' => 'Manajemen Informatika',
                'rank_group' => 'VII',
                'photo' => 'images/website/staff/teacher_35_1794077560.png',
            ],
            [
                'nip' => '197201282025212013',
                'name' => 'Yeti Nurhayati, S.Pd.I.',
                'gender' => 'P',
                'email' => 'yetinurhayati@sman1lengkong.sch.id',
                'phone' => '081563212013',
                'role' => 'staff',
                'roles' => ['staff', 'ta_kesiswaan'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Pengadministrasi Layanan Kesiswaan',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Pengadministrasi Layanan Kesiswaan & Ketatausahaan',
                'education_level' => 'S1',
                'education_institution' => 'IAI / STAI Sukabumi',
                'education_major' => 'Pendidikan Agama Islam',
                'rank_group' => 'IX',
                'photo' => 'images/website/staff/teacher_36_1794366375.png',
            ],
            [
                'nip' => '199501172025211109',
                'name' => 'Rian Hadiansyah, S.Pd.',
                'gender' => 'L',
                'email' => 'rianhadiansyah@sman1lengkong.sch.id',
                'phone' => '085617011109',
                'role' => 'bendahara',
                'roles' => ['bendahara', 'bendahara_bosp', 'staff'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Bendahara Pengeluaran Pembantu & BOP/BOS',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Bendahara Pengeluaran Pembantu BOSP & BOPD Sekolah',
                'education_level' => 'S1',
                'education_institution' => 'STKIP PGRI Sukabumi',
                'education_major' => 'Pendidikan Matematika',
                'rank_group' => 'IX',
                'photo' => 'images/website/staff/teacher_38_1794077536.jpg',
            ],
            [
                'nip' => '199511252025211112',
                'name' => 'Rayi Nopian Rosadi',
                'gender' => 'L',
                'email' => 'rayinopian@sman1lengkong.sch.id',
                'phone' => '087822251112',
                'role' => 'staff',
                'roles' => ['staff', 'ta_sarpras'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Pengadministrasi Layanan Sarana  & Prasarana',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Pengadministrasi Sarana Prasarana & Barang Milik Daerah (BMD)',
                'education_level' => 'S1',
                'education_institution' => 'Universitas Terbuka',
                'education_major' => 'Ilmu Pemerintahan',
                'rank_group' => 'V',
                'photo' => 'images/website/staff/teacher_37_1794077600.jpg',
            ],
            [
                'nip' => '199311022025211103',
                'name' => 'Hasbi',
                'gender' => 'L',
                'email' => 'hasbi@sman1lengkong.sch.id',
                'phone' => '089611021103',
                'role' => 'staff',
                'roles' => ['staff', 'ta_persuratan'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Pengadministrasi Layanan  Persuratan',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Pengadministrasi Persuratan, Kearsipan, & Ekspedisi Sekolah',
                'education_level' => 'D3',
                'education_institution' => 'Akademi Manajemen Sukabumi',
                'education_major' => 'Administrasi Perkantoran',
                'rank_group' => 'V',
                'photo' => 'images/website/staff/teacher_39_1794078349.png',
            ],
            [
                'nip' => '20202265003',
                'name' => 'Deti Kurnia',
                'gender' => 'P',
                'email' => 'detikurnia@sman1lengkong.sch.id',
                'phone' => '085800000003',
                'role' => 'staff',
                'roles' => ['staff', 'tu'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Pengadministrasi Layanan Umum',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'Tenaga Honorer / PTT',
                'additional_tasks' => 'Pelaksana Administrasi Umum & Layanan Administrasi Kantor TU',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'IPS',
                'rank_group' => '-',
                'photo' => 'images/website/staff/teacher_41_1794101337.jpg',
            ],
            [
                'nip' => '20202265002',
                'name' => 'Yadi',
                'gender' => 'L',
                'email' => 'yadi@sman1lengkong.sch.id',
                'phone' => '085800000002',
                'role' => 'staff',
                'roles' => ['staff', 'tu'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Pengadministrasi Layanan Umum',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'Tenaga Honorer / PTT',
                'additional_tasks' => 'Pelaksana Layanan Khusus, Kebersihan & Operasional Kantor TU',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMAN 1 Lengkong',
                'education_major' => 'IPA/IPS',
                'rank_group' => '-',
                'photo' => null,
            ],
            [
                'nip' => '20202265005',
                'name' => 'Herdiansyah',
                'gender' => 'L',
                'email' => 'herdiansyah@sman1lengkong.sch.id',
                'phone' => '085800000005',
                'role' => 'staff',
                'roles' => ['staff', 'tu'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Tenaga Kependidikan (Staf TU)',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'Tenaga Honorer / PTT',
                'additional_tasks' => 'Tenaga Administrasi & Tata Kelola Dokumen TU',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMAN 1 Lengkong',
                'education_major' => 'IPS',
                'rank_group' => '-',
                'photo' => 'images/website/staff/tu_1795717572_xRoU_1795758995.jpg',
            ],
            [
                'nip' => '20202265007',
                'name' => 'Ahmad Fauji',
                'gender' => 'L',
                'email' => 'ahmadfauji@sman1lengkong.sch.id',
                'phone' => '085800000007',
                'role' => 'staff',
                'roles' => ['staff', 'tu'],
                'title' => 'Tenaga Kependidikan',
                'position' => 'Tenaga Kependidikan (Staf TU)',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'Tenaga Honorer / PTT',
                'additional_tasks' => 'Tenaga Administrasi & Layanan Tata Usaha',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMAN 1 Lengkong',
                'education_major' => 'IPA',
                'rank_group' => '-',
                'photo' => 'images/website/staff/tu_1795758978_fNcF.jpg',
            ],
        ];
    }

    /**
     * Daftar Resmi Petugas Satpam / Keamanan Sekolah SMAN 1 Lengkong - 3 Orang
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getSatpamStaffList(): array
    {
        return [
            [
                'nip' => '20202265008',
                'name' => 'Anjas',
                'gender' => 'L',
                'email' => 'anjas.satpam@sman1lengkong.sch.id',
                'phone' => '081234567801',
                'role' => 'satpam',
                'roles' => ['satpam'],
                'title' => 'Satpam / Keamanan',
                'position' => 'Petugas Keamanan Gerbang Utama (Satpam)',
                'employment_type' => 'Tenaga Keamanan',
                'employment_status' => 'Satpam / Keamanan',
                'additional_tasks' => 'Petugas Keamanan Gerbang Utama & Ketertiban Lingkungan Sekolah',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'Umum',
                'rank_group' => '-',
                'photo' => null,
            ],
            [
                'nip' => '20202265009',
                'name' => 'Deni Abdul Malik',
                'gender' => 'L',
                'email' => 'deni.satpam@sman1lengkong.sch.id',
                'phone' => '081234567802',
                'role' => 'satpam',
                'roles' => ['satpam'],
                'title' => 'Satpam / Keamanan',
                'position' => 'Petugas Keamanan Gerbang Utama (Satpam)',
                'employment_type' => 'Tenaga Keamanan',
                'employment_status' => 'Satpam / Keamanan',
                'additional_tasks' => 'Petugas Keamanan Gerbang & Pos Keamanan Sekolah',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'Umum',
                'rank_group' => '-',
                'photo' => null,
            ],
            [
                'nip' => '20202265010',
                'name' => 'Deden Apriansyah',
                'gender' => 'L',
                'email' => 'deden.satpam@sman1lengkong.sch.id',
                'phone' => '081234567803',
                'role' => 'satpam',
                'roles' => ['satpam'],
                'title' => 'Satpam / Keamanan',
                'position' => 'Petugas Keamanan Gerbang Utama (Satpam)',
                'employment_type' => 'Tenaga Keamanan',
                'employment_status' => 'Satpam / Keamanan',
                'additional_tasks' => 'Petugas Keamanan Gerbang Utama, Patroli & Pengamanan Kampus',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'Umum',
                'rank_group' => '-',
                'photo' => 'images/website/staff/satpam_1795717076_gwGc_1795758790.jpg',
            ],
        ];
    }

    /**
     * Memulihkan atau menyinkronkan seluruh staf TU dan Satpam ke tabel Users, Teachers, dan Employees.
     *
     * @return array{tu_count: int, satpam_count: int, total: int, details: array<string>}
     */
    public static function seedOrRestoreStaff(): array
    {
        // 0. Bersihkan Satpam Dummy jika ada (Asep Saepudin, Ahmad Suhendar, Bambang Sudibyo)
        $dummyNames = ['Asep Saepudin', 'Ahmad Suhendar', 'Bambang Sudibyo'];
        Teacher::whereIn('name', $dummyNames)->delete();
        Employee::whereIn('name', $dummyNames)->delete();
        User::whereIn('name', $dummyNames)->delete();

        $tuList = self::getTuStaffList();
        $satpamList = self::getSatpamStaffList();
        $allStaff = array_merge($tuList, $satpamList);

        $details = [];
        $tuProcessed = 0;
        $satpamProcessed = 0;

        foreach ($allStaff as $staffData) {
            $nip = $staffData['nip'];
            $name = $staffData['name'];
            $email = $staffData['email'];
            $phone = $staffData['phone'];
            $role = $staffData['role'];
            $roles = $staffData['roles'] ?? [$role];
            $photo = $staffData['photo'] ?? null;
            $isSatpam = ($staffData['employment_type'] === 'Tenaga Keamanan');

            // 1. User Account
            $user = User::where('nip', $nip)
                ->orWhere('username', $nip)
                ->orWhere('email', $email)
                ->first();

            $userPayload = [
                'name' => $name,
                'username' => $user?->username ?: $nip,
                'nip' => $nip,
                'email' => $email,
                'phone' => $phone ?: $user?->phone,
                'role' => $role,
                'roles' => array_values(array_unique(array_merge($user?->roles ?? [], $roles))),
                'is_active' => true,
            ];
            if ($photo) {
                $userPayload['avatar'] = $photo;
            }

            if (! $user) {
                $userPayload['password'] = Hash::make($nip);
                $user = User::create($userPayload);
            } else {
                $user->update($userPayload);
            }

            // Sync user roles relationship
            $roleModels = Role::whereIn('name', $user->roles ?? [$role])->get();
            if ($roleModels->isNotEmpty()) {
                $user->roles()->sync($roleModels->pluck('id'));
                $primaryRole = $roleModels->firstWhere('name', $role) ?? $roleModels->first();
                if ($primaryRole) {
                    $user->updateQuietly(['active_role_id' => $primaryRole->id]);
                }
            }

            // 2. Teacher Record
            $teacher = Teacher::where('nip', $nip)
                ->orWhere('user_id', $user->id)
                ->first();

            $teacherAttributes = [
                'user_id' => $user->id,
                'nip' => $nip,
                'name' => $name,
                'gender' => $staffData['gender'],
                'phone' => $phone,
                'title' => $staffData['title'],
                'position' => $staffData['position'],
                'employment_type' => $staffData['employment_type'],
                'employment_status' => $staffData['employment_status'],
                'additional_tasks' => $staffData['additional_tasks'],
                'rank_group' => $staffData['rank_group'] ?? null,
                'education_level' => $staffData['education_level'] ?? 'S1',
                'education_institution' => $staffData['education_institution'] ?? null,
                'education_major' => $staffData['education_major'] ?? null,
                'is_active' => true,
            ];

            if (! $teacher) {
                $teacher = Teacher::create($teacherAttributes);
            } else {
                $teacher->update($teacherAttributes);
            }

            // 3. Employee Record
            $employeePayload = [
                'nip' => $nip,
                'name' => $name,
                'gender' => $staffData['gender'],
                'phone' => $phone,
                'position' => $staffData['position'],
                'employment_type' => $staffData['employment_type'],
                'employment_status' => $staffData['employment_status'],
                'additional_tasks' => $staffData['additional_tasks'],
                'rank_group' => $staffData['rank_group'] ?? null,
                'education_level' => $staffData['education_level'] ?? 'S1',
                'education_institution' => $staffData['education_institution'] ?? null,
                'education_major' => $staffData['education_major'] ?? null,
                'leave_balance' => 12,
                'is_active' => true,
            ];
            if ($photo) {
                $employeePayload['photo_path'] = $photo;
            }

            Employee::updateOrCreate(
                ['user_id' => $user->id],
                $employeePayload
            );

            app(UserRoleSyncService::class)->syncUserRolesFromMasterData(
                $user->fresh(['teacher']),
                $userPayload['roles'],
                $role,
                true
            );

            if ($isSatpam) {
                $satpamProcessed++;
                $details[] = "Satpam: {$name} ({$nip}) -> {$staffData['position']}";
            } else {
                $tuProcessed++;
                $details[] = "TU: {$name} ({$nip}) -> {$staffData['position']}";
            }
        }

        // Sinkronisasi data otoritatif 40 PTK ke website_staff_json
        self::syncAuthoritativeWebsiteStaffJson();

        AuditLog::log('RESTORE_STAFF', 'Teacher', null, null, [
            'tu_count' => $tuProcessed,
            'satpam_count' => $satpamProcessed,
            'total' => count($allStaff),
        ]);

        return [
            'tu_count' => $tuProcessed,
            'satpam_count' => $satpamProcessed,
            'total' => count($allStaff),
            'details' => $details,
        ];
    }

    /**
     * Membangun dan menyinkronkan 40 data lengkap PTK resmi (28 Guru + 9 TU + 3 Satpam)
     * beserta berkas foto fisiknya ke SchoolSetting 'website_staff_json'.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function syncAuthoritativeWebsiteStaffJson(): array
    {
        $teachers = TeacherMasterService::getOfficialTeachersList();
        $tuList = self::getTuStaffList();
        $satpamList = self::getSatpamStaffList();

        $staff = [];
        $order = 1;

        // 1. Dewan Guru (28 Orang)
        foreach ($teachers as $g) {
            $isKepalaSekolah = stripos($g['name'], 'Pian Sopian') !== false || stripos($g['title'] ?? '', 'Kepala Sekolah') !== false;
            $staff[] = [
                'id' => 'teacher_'.($g['no'] ?? $order),
                'category' => 'guru',
                'name' => $g['name'],
                'nip' => $g['nip'],
                'gender' => $g['gender'] ?? 'L',
                'employment_status' => $g['employment_status'] ?? 'PNS / ASN',
                'mapel' => $g['teaching_subject'] ?? ($isKepalaSekolah ? 'Kimia' : 'Mata Pelajaran Umum'),
                'duty' => $isKepalaSekolah ? 'Kepala SMAN 1 Lengkong' : ($g['position'] ?? ($g['title'] ?? 'Guru Pengajar')),
                'tu_duty' => '',
                'photo' => $g['photo'] ?? null,
                'phone' => '',
                'order' => $order++,
                'is_active' => true,
            ];
        }

        // 2. Staf Tata Usaha (9 Orang)
        foreach ($tuList as $tu) {
            $staff[] = [
                'id' => 'tu_staff_'.($order),
                'category' => 'staf_tu',
                'name' => $tu['name'],
                'nip' => $tu['nip'],
                'gender' => $tu['gender'] ?? 'L',
                'employment_status' => $tu['employment_status'] ?? 'Tenaga Kependidikan',
                'mapel' => '',
                'duty' => $tu['position'] ?? 'Tenaga Administrasi Sekolah',
                'tu_duty' => $tu['position'] ?? 'Tenaga Administrasi Sekolah',
                'satpam_duty' => $tu['position'] ?? 'Tenaga Administrasi Sekolah',
                'photo' => $tu['photo'] ?? null,
                'phone' => $tu['phone'] ?? '',
                'order' => $order++,
                'is_active' => true,
            ];
        }

        // 3. Satpam / Keamanan (3 Orang)
        foreach ($satpamList as $satpam) {
            $staff[] = [
                'id' => 'satpam_staff_'.($order),
                'category' => 'satpam',
                'name' => $satpam['name'],
                'nip' => $satpam['nip'],
                'gender' => $satpam['gender'] ?? 'L',
                'employment_status' => 'Satpam / Keamanan',
                'mapel' => '-',
                'duty' => $satpam['position'] ?? 'Petugas Keamanan Gerbang Utama (Satpam)',
                'tu_duty' => $satpam['position'] ?? 'Petugas Keamanan Gerbang Utama (Satpam)',
                'satpam_duty' => $satpam['position'] ?? 'Petugas Keamanan Gerbang Utama (Satpam)',
                'photo' => $satpam['photo'] ?? null,
                'phone' => $satpam['phone'] ?? '',
                'order' => $order++,
                'is_active' => true,
            ];
        }

        // Simpan ke SchoolSetting agar Kios TV dan Website Sekolah langsung sinkron
        try {
            SchoolSetting::set('website_staff_json', json_encode(array_values($staff)), 'website', 'Daftar Guru, Staf TU & Satpam Website');
        } catch (\Throwable $e) {
            // Abaikan jika database terkunci
        }

        return $staff;
    }
}
