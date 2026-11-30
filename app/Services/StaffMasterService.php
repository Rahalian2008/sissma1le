<?php

namespace App\Services;

use App\Http\Controllers\WebsiteContentController;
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
     * Daftar Resmi Staf Tata Usaha (Tenaga Kependidikan) SMAN 1 Lengkong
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
                'position' => 'Tenaga Administrasi Kesiswaan',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Pengadministrasi Layanan Kesiswaan & Ketatausahaan',
                'education_level' => 'S1',
                'education_institution' => 'IAI / STAI Sukabumi',
                'education_major' => 'Pendidikan Agama Islam',
                'rank_group' => 'IX',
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
                'position' => 'Tenaga Administrasi Sarpras & BMD',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Pengadministrasi Sarana Prasarana & Barang Milik Daerah (BMD)',
                'education_level' => 'S1',
                'education_institution' => 'Universitas Terbuka',
                'education_major' => 'Ilmu Pemerintahan',
                'rank_group' => 'V',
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
                'position' => 'Bendahara Sekolah & BOSP',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Bendahara Pengeluaran Pembantu BOSP & BOPD Sekolah',
                'education_level' => 'S1',
                'education_institution' => 'STKIP PGRI Sukabumi',
                'education_major' => 'Pendidikan Matematika',
                'rank_group' => 'IX',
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
                'position' => 'Tenaga Administrasi Persuratan & Arsip',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'PPPK PW',
                'additional_tasks' => 'Pengadministrasi Persuratan, Kearsipan, & Ekspedisi Sekolah',
                'education_level' => 'D3',
                'education_institution' => 'Akademi Manajemen Sukabumi',
                'education_major' => 'Administrasi Perkantoran',
                'rank_group' => 'V',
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
                'position' => 'Pelaksana Urusan Layanan Khusus & TU',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'NON ASN',
                'additional_tasks' => 'Pelaksana Layanan Khusus, Kebersihan & Operasional Kantor TU',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMAN 1 Lengkong',
                'education_major' => 'IPA/IPS',
                'rank_group' => '-',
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
                'position' => 'Pelaksana Urusan Administrasi Umum TU',
                'employment_type' => 'Tenaga Kependidikan',
                'employment_status' => 'NON ASN',
                'additional_tasks' => 'Pelaksana Administrasi Umum & Layanan Administrasi Kantor TU',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'IPS',
                'rank_group' => '-',
            ],
        ];
    }

    /**
     * Daftar Resmi Petugas Satpam / Keamanan Sekolah SMAN 1 Lengkong
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getSatpamStaffList(): array
    {
        return [
            [
                'nip' => '20202265004',
                'name' => 'Asep Saepudin',
                'gender' => 'L',
                'email' => 'asepsaepudin.satpam@sman1lengkong.sch.id',
                'phone' => '081234567896',
                'role' => 'satpam',
                'roles' => ['satpam'],
                'title' => 'Satpam / Keamanan',
                'position' => 'Petugas Keamanan Gerbang Utama & Pos Satpam',
                'employment_type' => 'Tenaga Keamanan',
                'employment_status' => 'Satpam/Keamanan',
                'additional_tasks' => 'Petugas Keamanan Gerbang Utama, Monitoring Masuk/Keluar, & School Pass',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'Umum',
                'rank_group' => '-',
            ],
            [
                'nip' => '20202265005',
                'name' => 'Ahmad Suhendar',
                'gender' => 'L',
                'email' => 'ahmadsuhendar.satpam@sman1lengkong.sch.id',
                'phone' => '081234567899',
                'role' => 'satpam',
                'roles' => ['satpam'],
                'title' => 'Satpam / Keamanan',
                'position' => 'Petugas Keamanan Pos Gerbang & Patroli Lingkungan',
                'employment_type' => 'Tenaga Keamanan',
                'employment_status' => 'Satpam/Keamanan',
                'additional_tasks' => 'Petugas Keamanan Gerbang, Patroli Ketertiban Lingkungan Sekolah, & Buku Tamu',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'Umum',
                'rank_group' => '-',
            ],
            [
                'nip' => '20202265006',
                'name' => 'Bambang Sudibyo',
                'gender' => 'L',
                'email' => 'bambangsudibyo.satpam@sman1lengkong.sch.id',
                'phone' => '081234567898',
                'role' => 'satpam',
                'roles' => ['satpam'],
                'title' => 'Satpam / Keamanan',
                'position' => 'Komandan Regu (Danru) Satpam',
                'employment_type' => 'Tenaga Keamanan',
                'employment_status' => 'Satpam/Keamanan',
                'additional_tasks' => 'Komandan Regu (Danru) Pengamanan Sekolah, Koordinasi Pos Satpam & Ketertiban Umum',
                'education_level' => 'SMA / Sederajat',
                'education_institution' => 'SMA Sukabumi',
                'education_major' => 'Umum',
                'rank_group' => '-',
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
            $isSatpam = ($staffData['employment_type'] === 'Tenaga Keamanan');

            // 1. User Account
            $user = User::where('nip', $nip)
                ->orWhere('username', $nip)
                ->orWhere('email', $email)
                ->first();

            if (! $user) {
                $user = User::create([
                    'name' => $name,
                    'username' => $nip,
                    'nip' => $nip,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => Hash::make($nip),
                    'role' => $role,
                    'roles' => $roles,
                    'is_active' => true,
                ]);
            } else {
                $user->update([
                    'name' => $name,
                    'username' => $user->username ?: $nip,
                    'nip' => $nip,
                    'phone' => $phone ?: $user->phone,
                    'role' => $role,
                    'roles' => array_values(array_unique(array_merge($user->roles ?? [], $roles))),
                    'is_active' => true,
                ]);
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
            Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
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
                ]
            );

            if ($isSatpam) {
                $satpamProcessed++;
                $details[] = "Satpam: {$name} ({$nip}) -> {$staffData['position']}";
            } else {
                $tuProcessed++;
                $details[] = "TU: {$name} ({$nip}) -> {$staffData['position']}";
            }
        }

        // Re-sync website staff setting so Website Sekolah and Kios also have full staff
        try {
            $liveStaff = WebsiteContentController::buildInitialStaffFromMaster();
            SchoolSetting::set('website_staff_json', json_encode(array_values($liveStaff)), 'website', 'Daftar Guru, Staf TU & Satpam Website');
        } catch (\Throwable $e) {
            // Non-critical if website controller is unavailable
        }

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
}
