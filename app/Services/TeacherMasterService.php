<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TeacherMasterService
{
    /**
     * Daftar Resmi 28 Guru SMAN 1 Lengkong TP 2026/2027
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getOfficialTeachersList(): array
    {
        return [
            [
                'no' => 1,
                'nip' => '198009132008011005',
                'name' => 'Pian Sopian, S.Pd., MM.Pd.',
                'gender' => 'L',
                'email' => 'kepsek@sman1lengkong.sch.id',
                'role' => 'kepala_sekolah',
                'roles' => ['kepala_sekolah', 'guru'],
                'title' => 'Kepala Sekolah',
                'position' => 'Kepala SMA Negeri 1 Lengkong',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'IV/a',
                'teaching_subject' => 'Kimia',
                'photo' => 'images/website/staff/teacher_7_1794077659.jpg',
            ],
            [
                'no' => 2,
                'nip' => '197006121991032004',
                'name' => 'Eti Nurhayati, M.Pd.',
                'gender' => 'P',
                'email' => 'etinurhayati@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Bahasa Indonesia',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'IV/a',
                'teaching_subject' => 'Bahasa Indonesia',
                'photo' => 'images/website/staff/teacher_8_1794366332.png',
            ],
            [
                'no' => 3,
                'nip' => '196806122000101001',
                'name' => 'Undang Mulyana, S.Pd.I, M.Pd.',
                'gender' => 'L',
                'email' => 'undangmulyana@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wakasek_sarpras'],
                'title' => 'Guru PJOK & PABP',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'IV/a',
                'teaching_subject' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'photo' => 'images/website/staff/teacher_9_1794366264.png',
            ],
            [
                'no' => 4,
                'nip' => '197803102008012006',
                'name' => 'Ida Marttin Maolidah, SP. M.Pd.',
                'gender' => 'P',
                'email' => 'idamarttin@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'koordinator_bk'],
                'title' => 'Guru Fisika & Bahasa Sunda',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'IV/a',
                'teaching_subject' => 'Fisika',
                'photo' => 'images/website/staff/teacher_10_1794366251.png',
            ],
            [
                'no' => 5,
                'nip' => '197911162008012007',
                'name' => 'Winda Dwi Atyani, S.Pd., M.Pd.',
                'gender' => 'P',
                'email' => 'windadwiatyani@sman1lengkong.sch.id',
                'role' => 'wakasek_kesiswaan',
                'roles' => ['wakasek_kesiswaan', 'guru'],
                'title' => 'Guru Sejarah & Wakasek Kesiswaan',
                'position' => 'Wakil Kepala Sekolah Bidang Kesiswaan',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'IV/a',
                'teaching_subject' => 'Sejarah',
                'photo' => 'images/website/staff/teacher_11_1794103559.png',
            ],
            [
                'no' => 6,
                'nip' => '198004172010012014',
                'name' => 'Anne Listiyani, S.Si., M.Pd.',
                'gender' => 'P',
                'email' => 'annelistiyani@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wakasek_kurikulum'],
                'title' => 'Guru Biologi & Wakasek Kurikulum',
                'position' => 'Wakil Kepala Sekolah Bidang Kurikulum',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/d',
                'teaching_subject' => 'Biologi',
                'photo' => 'images/website/staff/teacher_12_1794077794.JPG',
            ],
            [
                'no' => 7,
                'nip' => '197405212014101002',
                'name' => 'Duduh Aliansah, S.T., S.Pd.',
                'gender' => 'L',
                'email' => 'duduhaliansah@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Matematika & PKWU',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/c',
                'teaching_subject' => 'Matematika',
                'photo' => 'images/website/staff/teacher_13_1794077910.jpg',
            ],
            [
                'no' => 8,
                'nip' => '197510262014102001',
                'name' => 'Nani Widyaningsih, S.H.',
                'gender' => 'P',
                'email' => 'naniwidyaningsih@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Bahasa Indonesia & Pendidikan Pancasila',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/c',
                'teaching_subject' => 'Bahasa Indonesia',
                'photo' => 'images/website/staff/teacher_14_1794366221.png',
            ],
            [
                'no' => 9,
                'nip' => '199002082020122011',
                'name' => 'Eni Rahayu, S.Pd.',
                'gender' => 'P',
                'email' => 'enirahayu@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Ekonomi, Geografi & Pembina Papkhas',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/b',
                'teaching_subject' => 'Ekonomi',
                'photo' => null,
            ],
            [
                'no' => 10,
                'nip' => '199412242020122026',
                'name' => 'Tri Lestari, S.Pd.',
                'gender' => 'P',
                'email' => 'trilestari@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Ekonomi & PKWU',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/b',
                'teaching_subject' => 'Ekonomi',
                'photo' => 'images/website/staff/teacher_16_1794078232.jpg',
            ],
            [
                'no' => 11,
                'nip' => '199708122020122023',
                'name' => 'Ai Kartini, S.Pd.',
                'gender' => 'P',
                'email' => 'aikartini@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Kimia & Pembina KIR',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/b',
                'teaching_subject' => 'Kimia',
                'photo' => 'images/website/staff/teacher_17_1794077761.jpg',
            ],
            [
                'no' => 12,
                'nip' => '198205112014112001',
                'name' => 'Vamil Setiawati, S.Pd.Bio',
                'gender' => 'P',
                'email' => 'vamilsetiawati@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'kepala_perpustakaan'],
                'title' => 'Guru Biologi & Kepala Perpustakaan',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PNS',
                'rank_group' => 'III/c',
                'teaching_subject' => 'Biologi',
                'photo' => 'images/website/staff/teacher_18_1794100963.jpg',
            ],
            [
                'no' => 13,
                'nip' => '198012172022212004',
                'name' => 'Danti Sudianti, S.Pd.',
                'gender' => 'P',
                'email' => 'dantisudianti@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wakasek_humas', 'wali_kelas'],
                'title' => 'Guru Sosiologi & Wakasek Humas',
                'position' => 'Wakil Kepala Sekolah Bidang Humas',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Sosiologi',
                'photo' => 'images/website/staff/teacher_19_1794077862.jpg',
            ],
            [
                'no' => 14,
                'nip' => '198406252022212012',
                'name' => 'Rani Ramayanti, S.Pd.',
                'gender' => 'P',
                'email' => 'raniramayanti@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Bahasa Inggris & PKWU',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Bahasa Inggris',
                'photo' => 'images/website/staff/teacher_20_1794078149.jpg',
            ],
            [
                'no' => 15,
                'nip' => '198709062022212004',
                'name' => 'Ata Sri Mulyanti, S.Pd.',
                'gender' => 'P',
                'email' => 'atasrimulyanti@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Matematika, B. Sunda & Pembina DKs-Art',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Matematika',
                'photo' => 'images/website/staff/teacher_21_1794077809.jpg',
            ],
            [
                'no' => 16,
                'nip' => '198905162022212015',
                'name' => 'Melisa Irvianti, S.Pd.',
                'gender' => 'P',
                'email' => 'melisairvianti@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Matematika, Seni Budaya & Pembina Pramuka',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Matematika',
                'photo' => 'images/website/staff/teacher_22_1794103579.png',
            ],
            [
                'no' => 17,
                'nip' => '199212042022211003',
                'name' => 'Burhanudin Yusuf, S.Kom.',
                'gender' => 'L',
                'email' => 'burhanudinyusuf@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Informatika & PKWU',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Informatika',
                'photo' => 'images/website/staff/teacher_23_1794077838.jpg',
            ],
            [
                'no' => 18,
                'nip' => '198303242022211010',
                'name' => 'Rahmat Hidayat, S.Kom.',
                'gender' => 'L',
                'email' => 'rahmathidayat@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Informatika & Pembina Computer Club',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Informatika',
                'photo' => 'images/website/staff/teacher_24_1794078129.jpg',
            ],
            [
                'no' => 19,
                'nip' => '199411192022211003',
                'name' => 'Fajar Wahid Kurniawan, S.Pd.',
                'gender' => 'L',
                'email' => 'fajarwahid@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Seni Budaya & Bahasa Sunda',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Seni Budaya',
                'photo' => 'images/website/staff/teacher_25_1794078022.jpg',
            ],
            [
                'no' => 20,
                'nip' => '199502202022211007',
                'name' => 'Din Puji Abdu Jihad, S.Kom.',
                'gender' => 'L',
                'email' => 'dinpujiabdu@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Informatika & PKWU',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Informatika',
                'photo' => 'images/website/staff/teacher_26_1794077893.jpeg',
            ],
            [
                'no' => 21,
                'nip' => '197708262024211002',
                'name' => 'Agus Setiawan, S.Pd.',
                'gender' => 'L',
                'email' => 'agussetiawan@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas'],
                'title' => 'Guru Pendidikan Pancasila',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Pendidikan Pancasila',
                'photo' => 'images/website/staff/teacher_27_1794077685.jpg',
            ],
            [
                'no' => 22,
                'nip' => '198507312023211004',
                'name' => 'Dery Nurmansyah, S.Pd.',
                'gender' => 'L',
                'email' => 'derynurmansyah@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru PJOK, Seni Budaya & Pembina Futsal',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK',
                'rank_group' => 'IX',
                'teaching_subject' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'photo' => 'images/website/staff/teacher_34_1794077879.jpg',
            ],
            [
                'no' => 23,
                'nip' => '197601032025211052',
                'name' => 'Bahrul Ulum, S.S.',
                'gender' => 'L',
                'email' => 'bahrululum@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Bahasa Arab, PABP & Pembina IRMA',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK PW',
                'rank_group' => 'IX',
                'teaching_subject' => 'Bahasa Arab',
                'photo' => 'images/website/staff/teacher_28_1794366349.png',
            ],
            [
                'no' => 24,
                'nip' => '198812302025212129',
                'name' => 'Restu, S.Pd.',
                'gender' => 'L',
                'email' => 'restu@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Matematika, B. Sunda & Pembina Marching',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK PW',
                'rank_group' => 'IX',
                'teaching_subject' => 'Matematika Tingkat Lanjut',
                'photo' => 'images/website/staff/teacher_29_1794078181.JPG',
            ],
            [
                'no' => 25,
                'nip' => '198807012025211201',
                'name' => 'Muhyidin Abdurrasyid, S.Pd.',
                'gender' => 'L',
                'email' => 'muhyidin@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru B. Inggris, PABP & Pembina Volley Ball',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK PW',
                'rank_group' => 'IX',
                'teaching_subject' => 'Bahasa Inggris',
                'photo' => 'images/website/staff/teacher_30_1794366281.png',
            ],
            [
                'no' => 26,
                'nip' => '199202142025212166',
                'name' => 'Neng Siti Irma Yulia, S.Pd.',
                'gender' => 'P',
                'email' => 'nengsitiirma@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Sejarah, Geografi & Pembina PMR',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK PW',
                'rank_group' => 'IX',
                'teaching_subject' => 'Sejarah',
                'photo' => 'images/website/staff/teacher_31_1794103288.jpg',
            ],
            [
                'no' => 27,
                'nip' => '199010232025211127',
                'name' => 'Sujandi, S.Sos.',
                'gender' => 'L',
                'email' => 'sujandi@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Sosiologi, PABP & Pembina Pramuka',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'PPPK PW',
                'rank_group' => 'IX',
                'teaching_subject' => 'Sosiologi',
                'photo' => 'images/website/staff/teacher_32_1794366295.png',
            ],
            [
                'no' => 28,
                'nip' => '20202265001',
                'name' => 'Ilham Maulana, S.Pd.',
                'gender' => 'L',
                'email' => 'ilhammaulana@sman1lengkong.sch.id',
                'role' => 'guru',
                'roles' => ['guru', 'wali_kelas', 'pembina_ekstra'],
                'title' => 'Guru Kimia & Pembina Doremi Band',
                'position' => 'Guru Mata Pelajaran',
                'employment_type' => 'Guru',
                'employment_status' => 'GTT',
                'rank_group' => '-',
                'teaching_subject' => 'Kimia',
                'photo' => 'images/website/staff/teacher_33_1794078047.jpg',
            ],
        ];
    }

    /**
     * Sinkronisasi data guru dan akun login ke database
     *
     * @return array{teachers_count: int, users_count: int, details: array<string>}
     */
    public static function seedOrSyncTeachers(): array
    {
        $list = self::getOfficialTeachersList();
        $teachersCount = 0;
        $usersCount = 0;
        $details = [];

        foreach ($list as $data) {
            $nip = $data['nip'];
            $name = $data['name'];
            $cleanName = preg_replace('/,.*$/', '', $name); // e.g. "Pian Sopian"
            $email = $data['email'];
            $role = $data['role'];
            $roles = $data['roles'];

            // 1. Akun User Login
            $user = User::where('nip', $nip)
                ->orWhere('username', $nip)
                ->orWhere('email', $email)
                ->first();

            if (! $user) {
                // Cek berdasarkan nama
                $user = User::where('name', 'like', "%{$cleanName}%")->first();
            }

            $photo = $data['photo'] ?? null;
            $userData = [
                'name' => $name,
                'nip' => $nip,
                'username' => $nip,
                'email' => $email,
                'role' => $role,
                'roles' => $roles,
                'is_active' => true,
            ];
            if ($photo) {
                $userData['avatar'] = $photo;
            }

            if (! $user) {
                $userData['password'] = Hash::make($nip ?: 'sman1lengkong');
                $user = User::create($userData);
                $usersCount++;
            } else {
                $user->update($userData);
            }

            // Sync User Roles
            foreach ($roles as $rName) {
                $roleModel = Role::where('name', $rName)->first();
                if ($roleModel && ! $user->hasRole($rName)) {
                    $user->rolesRelation()->syncWithoutDetaching([$roleModel->id]);
                }
            }

            // 2. Data Teacher di tabel teachers
            $teacher = Teacher::where('nip', $nip)
                ->orWhere('name', 'like', "%{$cleanName}%")
                ->first();

            $teacherData = [
                'user_id' => $user->id,
                'nip' => $nip,
                'name' => $name,
                'gender' => $data['gender'],
                'employment_type' => 'Guru',
                'employment_status' => $data['employment_status'],
                'rank_group' => $data['rank_group'],
                'title' => $data['title'],
                'position' => $data['position'],
                'teaching_subject' => $data['teaching_subject'],
                'subject' => $data['teaching_subject'],
                'is_active' => true,
            ];

            if ($teacher) {
                $teacher->update($teacherData);
            } else {
                $teacher = Teacher::create($teacherData);
            }
            $teachersCount++;

            // 3. Employee record
            $employeeData = [
                'nip' => $nip,
                'name' => $name,
                'gender' => $data['gender'],
                'employment_type' => 'Guru',
                'employment_status' => $data['employment_status'],
                'rank_group' => $data['rank_group'],
                'position' => $data['position'],
                'teaching_subject' => $data['teaching_subject'],
            ];
            if ($photo) {
                $employeeData['photo_path'] = $photo;
            }
            Employee::updateOrCreate(
                ['user_id' => $user->id],
                $employeeData
            );

            app(UserRoleSyncService::class)->syncUserRolesFromMasterData(
                $user->fresh(['teacher']),
                $roles,
                $role,
                true
            );

            $details[] = "Guru {$name} ({$nip}) tersinkron.";
        }

        return [
            'teachers_count' => $teachersCount,
            'users_count' => $usersCount,
            'details' => $details,
        ];
    }
}
