<?php

namespace App\Services;

use App\Models\CbtExam;
use App\Models\CbtRoom;
use App\Models\CbtRoomStudent;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CbtDocumentService
{
    /**
     * Ambil metadata identitas resmi sekolah untuk kop surat dan dokumen ujian.
     *
     * @return array<string, mixed>
     */
    public function getSchoolMetadata(): array
    {
        $identity = SchoolIdentity::current();

        $logoPath = SchoolSetting::get('school_logo') ?: ($identity?->logo_path ?? null);
        $kopPath = SchoolSetting::get('school_kop')
            ?: (SchoolSetting::get('kop_surat_image')
            ?: (SchoolSetting::get('kop_image') ?: ($identity?->header_image_path ?? null)));

        $resolvePublicAsset = static function (?string $path): ?string {
            if (empty($path)) {
                return null;
            }
            $clean = ltrim($path, '/');
            if (str_starts_with($path, 'http')) {
                return $path;
            }
            if (Storage::disk('public')->exists($clean) || file_exists(public_path('storage/'.$clean))) {
                return asset('storage/'.$clean);
            }
            if (file_exists(public_path($clean))) {
                return asset($clean);
            }

            return null;
        };

        $city = trim((string) ($identity?->city ?: SchoolSetting::get('school_city', 'Kabupaten Sukabumi')));
        $district = trim((string) ($identity?->district ?: SchoolSetting::get('school_district', 'Kecamatan Lengkong')));
        $signCity = trim((string) preg_replace('/^(Kabupaten|Kota|Kecamatan|Kec\.)\s+/i', '', $district ?: $city));

        return [
            'name' => $identity?->name ?: SchoolSetting::get('school_name', 'SMA Negeri 1 Lengkong'),
            'npsn' => $identity?->npsn ?: SchoolSetting::get('school_npsn', '20202265'),
            'address' => $identity?->address ?: SchoolSetting::get('school_address', 'Jl. Raya Lengkong No. 1, Desa Lengkong'),
            'headmaster_name' => $identity?->headmaster_name ?: SchoolSetting::get('headmaster_name', 'Pian Sopian, S.Pd., M.M.Pd'),
            'headmaster_nip' => $identity?->headmaster_nip ?: SchoolSetting::get('headmaster_nip', '198009132008011005'),
            'logo_path' => $logoPath,
            'logo_url' => $resolvePublicAsset($logoPath) ?? $identity?->logo_url,
            'header_image_path' => $kopPath,
            'kop_image' => $kopPath,
            'kop_image_url' => $resolvePublicAsset($kopPath),
            'city' => $city,
            'district' => $district,
            'sign_city' => $signCity !== '' ? $signCity : 'Lengkong',
            'province' => $identity?->province ?: SchoolSetting::get('school_province', 'JAWA BARAT'),
            'branch_office' => SchoolSetting::get('school_branch') ?: ($identity?->branch_office ?: 'CABANG DINAS PENDIDIKAN WILAYAH V'),
            'phone' => $identity?->phone ?: SchoolSetting::get('school_phone', '-'),
            'email' => $identity?->email ?: SchoolSetting::get('school_email', 'sman1lengkong@gmail.com'),
            'website' => $identity?->website ?: SchoolSetting::get('school_website', 'https://sman1lengkong.school'),
        ];
    }

    /**
     * Ambil daftar guru aktif untuk pilihan nama pengawas ruang ujian.
     *
     * @return Collection<int, Teacher>
     */
    public function getProctorCandidates(): Collection
    {
        if (! Schema::hasTable('teachers')) {
            return collect();
        }

        return Teacher::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nip']);
    }

    /**
     * Resolusikan pilihan pengawas ruang (dari ID guru, input manual, atau default ruang CBT).
     *
     * @return array{
     *     proctors: Collection<int, Teacher>,
     *     selectedProctorId: ?int,
     *     selectedProctorName: ?string,
     *     selectedProctorNip: ?string
     * }
     */
    public function resolveProctorSelection(
        ?int $proctorId = null,
        ?string $proctorName = null,
        ?string $roomName = null,
        ?CbtRoom $room = null
    ): array {
        $proctors = $this->getProctorCandidates();
        $selectedProctorId = null;
        $resolvedName = null;
        $resolvedNip = null;

        $manualName = trim((string) ($proctorName ?? ''));

        if ($proctorId) {
            $teacher = $proctors->firstWhere('id', $proctorId) ?? Teacher::find($proctorId, ['id', 'name', 'nip']);
            if ($teacher) {
                $selectedProctorId = $teacher->id;
                $resolvedName = $teacher->name;
                $resolvedNip = $teacher->nip ?: null;
            }
        }

        if ($resolvedName === null && $manualName !== '') {
            $resolvedName = $manualName;
            $matched = $proctors->first(fn (Teacher $t): bool => mb_strtolower(trim($t->name)) === mb_strtolower($manualName));
            if ($matched) {
                $selectedProctorId = $matched->id;
                $resolvedNip = $matched->nip ?: null;
            }
        }

        if ($resolvedName === null) {
            $roomProctor = $room?->proctor_name;
            if ($roomProctor === null && $roomName && Schema::hasTable('cbt_rooms')) {
                $roomProctor = CbtRoom::query()
                    ->where('name', $roomName)
                    ->orWhere('code', $roomName)
                    ->value('proctor_name');
            }
            if (! empty($roomProctor)) {
                $resolvedName = trim((string) $roomProctor);
                $matched = $proctors->first(fn (Teacher $t): bool => mb_strtolower(trim($t->name)) === mb_strtolower($resolvedName));
                if ($matched) {
                    $selectedProctorId = $matched->id;
                    $resolvedNip = $matched->nip ?: null;
                }
            }
        }

        return [
            'proctors' => $proctors,
            'selectedProctorId' => $selectedProctorId,
            'selectedProctorName' => $resolvedName,
            'selectedProctorNip' => $resolvedNip,
        ];
    }

    /**
     * Siapkan seluruh data untuk Cetak Dokumen Kisi-Kisi Soal.
     */
    public function prepareKisiKisiData(CbtExam $exam): array
    {
        $exam->loadMissing(['subject', 'teacher.user', 'questions', 'classes']);

        return [
            'school' => $this->getSchoolMetadata(),
            'exam' => $exam,
            'questions' => $exam->questions,
            'classes' => $exam->classes,
            'summary' => [
                'total_questions' => $exam->questions->count(),
                'multiple_choice' => $exam->questions->where('question_type', 'multiple_choice')->count(),
                'complex' => $exam->questions->where('question_type', 'complex_multiple_choice')->count(),
                'true_false' => $exam->questions->where('question_type', 'true_false')->count(),
                'matching' => $exam->questions->where('question_type', 'matching')->count(),
                'short_answer' => $exam->questions->where('question_type', 'short_answer')->count(),
                'essay' => $exam->questions->where('question_type', 'essay')->count(),
                'l1' => $exam->questions->where('cognitive_level', 'L1')->count(),
                'l2' => $exam->questions->where('cognitive_level', 'L2')->count(),
                'l3' => $exam->questions->where('cognitive_level', 'L3')->count(),
            ],
        ];
    }

    /**
     * Siapkan seluruh data untuk Cetak Dokumen Kartu Soal.
     */
    public function prepareKartuSoalData(CbtExam $exam): array
    {
        $exam->loadMissing(['subject', 'teacher.user', 'questions', 'classes']);

        return [
            'school' => $this->getSchoolMetadata(),
            'exam' => $exam,
            'questions' => $exam->questions,
        ];
    }

    /**
     * Ambil daftar ruang unik yang tersedia untuk paket ujian ini.
     *
     * @return array<int, string>
     */
    public function getAvailableRooms(CbtExam $exam): array
    {
        $sessionRooms = [];

        if (Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name')) {
            try {
                $sessionRooms = $exam->sessions()
                    ->whereNotNull('room_name')
                    ->where('room_name', '!=', '')
                    ->distinct()
                    ->pluck('room_name')
                    ->toArray();
            } catch (\Throwable $e) {
                $sessionRooms = [];
            }
        }

        $configuredRooms = (Schema::hasTable('cbt_exams') && Schema::hasColumn('cbt_exams', 'available_rooms') && is_array($exam->available_rooms))
            ? $exam->available_rooms
            : [];
        $merged = array_unique(array_merge($configuredRooms, $sessionRooms));
        sort($merged);

        return ! empty($merged) ? array_values($merged) : ['Ruang 01'];
    }

    /**
     * Otomatis membagi siswa ke ruang ujian (bisa selang-seling rombel / zig-zag maupun bertahap).
     *
     * @param  array<int, string>  $rooms
     */
    public function distributeStudentsToRooms(CbtExam $exam, array $rooms, int $capacity = 20, string $mode = 'zigzag'): int
    {
        $exam->loadMissing(['classes.students']);
        $classes = $exam->classes;

        if (empty($rooms)) {
            $rooms = ['Ruang 01'];
        }

        // Ambil seluruh siswa aktif dari rombel yang dipilih
        $studentsByClass = [];
        foreach ($classes as $cls) {
            $activeStudents = $cls->students()->where('is_active', true)->orderBy('name')->get();
            if ($activeStudents->isNotEmpty()) {
                $studentsByClass[$cls->id] = $activeStudents->values()->all();
            }
        }

        $allStudentsSorted = [];
        if ($mode === 'zigzag' && count($studentsByClass) > 1) {
            // Selang-seling siswa per rombel agar dalam satu ruang terdapat campuran rombel berbeda (misal 10A dan 11A)
            $classKeys = array_keys($studentsByClass);
            $maxCount = max(array_map('count', $studentsByClass));
            for ($i = 0; $i < $maxCount; $i++) {
                foreach ($classKeys as $cKey) {
                    if (isset($studentsByClass[$cKey][$i])) {
                        $allStudentsSorted[] = $studentsByClass[$cKey][$i];
                    }
                }
            }
        } else {
            foreach ($studentsByClass as $sList) {
                foreach ($sList as $s) {
                    $allStudentsSorted[] = $s;
                }
            }
        }

        $assignedCount = 0;
        $roomIndex = 0;
        $currentRoomCount = 0;
        $hasMasterRoomTables = Schema::hasTable('cbt_rooms') && Schema::hasTable('cbt_room_students');
        $masterRoomsMap = [];

        if ($hasMasterRoomTables) {
            foreach ($rooms as $rIdx => $rName) {
                $rName = trim((string) $rName);
                if ($rName === '') {
                    continue;
                }
                $masterRoomsMap[$rName] = CbtRoom::firstOrCreate(
                    ['name' => $rName],
                    [
                        'code' => strtoupper(Str::slug($rName, '-')),
                        'capacity' => max($capacity, 36),
                        'sort_order' => $rIdx + 1,
                        'is_active' => true,
                    ]
                );
            }
        }

        foreach ($allStudentsSorted as $student) {
            $currentRoom = $rooms[$roomIndex % count($rooms)];

            $session = $exam->sessions()->firstOrCreate(
                ['student_id' => $student->id],
                [
                    'status' => 'not_started',
                    'remaining_seconds' => $exam->duration_minutes * 60,
                ]
            );

            $session->ensureCredentials();
            if (Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name')) {
                $session->update([
                    'room_name' => $currentRoom,
                ]);
            }

            if ($hasMasterRoomTables && isset($masterRoomsMap[$currentRoom])) {
                CbtRoomStudent::updateOrCreate(
                    ['student_id' => $student->id],
                    [
                        'cbt_room_id' => $masterRoomsMap[$currentRoom]->id,
                        'seat_number' => sprintf('%02d', $currentRoomCount + 1),
                        'assigned_by' => Auth::id(),
                    ]
                );
            }

            $assignedCount++;
            $currentRoomCount++;

            if ($currentRoomCount >= $capacity && ($roomIndex + 1) < count($rooms)) {
                $roomIndex++;
                $currentRoomCount = 0;
            }
        }

        $exam->update([
            'available_rooms' => array_values(array_unique($rooms)),
        ]);

        return $assignedCount;
    }

    /**
     * Siapkan seluruh data untuk Cetak Kartu Peserta Ujian (per rombel atau seluruh peserta).
     */
    public function prepareKartuPesertaData(CbtExam $exam, ?int $classId = null, ?string $roomName = null): array
    {
        $exam->loadMissing(['subject', 'classes']);

        // Query siswa dari kelas terkait
        $query = Student::with(['schoolClass', 'user'])->where('is_active', true);

        if ($classId) {
            $query->where('class_id', $classId);
        } else {
            $classIds = $exam->classes->pluck('id')->toArray();
            $assignedStudentIds = $exam->sessions()->pluck('student_id')->toArray();
            if (! empty($classIds) || ! empty($assignedStudentIds)) {
                $query->where(function ($sub) use ($classIds, $assignedStudentIds): void {
                    if (! empty($classIds)) {
                        $sub->whereIn('class_id', $classIds);
                    }
                    if (! empty($assignedStudentIds)) {
                        $sub->orWhereIn('id', $assignedStudentIds);
                    }
                });
            }
        }

        $students = $query->orderBy('class_id')->orderBy('name')->get();

        // Pastikan setiap siswa memiliki sesi CBT / akun peserta
        $cards = [];
        $hasRoomCol = Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name');

        foreach ($students as $student) {
            $session = $exam->sessions()->firstOrCreate(
                ['student_id' => $student->id],
                [
                    'status' => 'not_started',
                    'remaining_seconds' => $exam->duration_minutes * 60,
                ]
            );

            $session->ensureCredentials();

            // Jika filter per ruang aktif, lewati yang tidak sesuai ruang
            if ($hasRoomCol && $roomName && ($session->room_name ?? null) !== $roomName) {
                continue;
            }

            $roomLabel = ($hasRoomCol && ! empty($session->room_name))
                ? $session->room_name
                : ('Ruang '.($student->schoolClass?->name ?? '01'));

            $cards[] = [
                'student' => $student,
                'session' => $session,
                'participant_number' => 'UJN-'.$student->nis.'-'.sprintf('%03d', $exam->id),
                'username' => $session->cbt_username,
                'password' => $session->cbt_password,
                'token' => $exam->token,
                'room' => $roomLabel,
            ];
        }

        return [
            'school' => $this->getSchoolMetadata(),
            'exam' => $exam,
            'cards' => $cards,
            'selectedClass' => $classId ? SchoolClass::find($classId) : null,
            'selectedRoom' => $roomName,
            'availableRooms' => $this->getAvailableRooms($exam),
        ];
    }

    /**
     * Siapkan data untuk Cetak Daftar Hadir Ujian.
     */
    public function prepareDaftarHadirData(
        CbtExam $exam,
        ?int $classId = null,
        ?string $roomName = null,
        bool $isManual = false,
        ?int $proctorId = null,
        ?string $proctorName = null
    ): array {
        $exam->loadMissing(['subject', 'teacher.user', 'classes']);

        $availableRooms = $this->getAvailableRooms($exam);
        $selectedClass = $classId ? SchoolClass::find($classId) : null;
        $hasRoomCol = Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name');
        $proctorInfo = $this->resolveProctorSelection(
            $proctorId,
            $proctorName,
            $roomName ?: ($availableRooms[0] ?? 'Ruang 01')
        );

        if ($isManual) {
            // Generate 30 baris manual kosong (blanko untuk pengawas)
            $rows = [];
            for ($i = 1; $i <= 30; $i++) {
                $rows[] = [
                    'no' => $i,
                    'participant_number' => '.........................',
                    'student' => null,
                    'nis' => '...................',
                    'name' => '..................................................................',
                    'class_name' => '............',
                    'has_attended' => false,
                    'session' => null,
                ];
            }

            return array_merge([
                'school' => $this->getSchoolMetadata(),
                'exam' => $exam,
                'selectedClass' => $selectedClass,
                'selectedRoom' => $roomName ?: ($availableRooms[0] ?? 'Ruang 01'),
                'availableRooms' => $availableRooms,
                'is_manual' => true,
                'rows' => $rows,
                'class_breakdown' => [],
                'stats' => [
                    'total' => 30,
                    'present' => 0,
                    'absent' => 0,
                    'signed' => 0,
                ],
            ], $proctorInfo);
        }

        $sessionQuery = $exam->sessions()->with(['student.schoolClass']);
        if ($hasRoomCol && $roomName) {
            $sessionQuery->where('room_name', $roomName);
        }
        if ($classId) {
            $sessionQuery->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        $sessions = collect();
        try {
            $sessions = $sessionQuery->get();
        } catch (\Throwable $e) {
            $fallbackQuery = $exam->sessions()->with(['student.schoolClass']);
            if ($classId) {
                $fallbackQuery->whereHas('student', function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                });
            }
            $sessions = $fallbackQuery->get();
        }

        // Jika belum ada sesi terdaftar sama sekali, inisialisasi sesi dari rombel ujian
        if ($sessions->isEmpty()) {
            $this->prepareKartuPesertaData($exam, $classId, $roomName);
            try {
                $sessions = $sessionQuery->get();
            } catch (\Throwable $e) {
                $sessions = $exam->sessions()->with(['student.schoolClass'])->get();
            }
        }

        $rows = [];
        $classStatsMap = [];
        foreach ($sessions as $index => $sess) {
            $student = $sess->student;
            if (! $student) {
                continue;
            }

            $isSigned = (bool) ($sess->attendance_validated ?? false) || ! empty($sess->attendance_signature_data);
            $hasAttended = $isSigned || in_array($sess->status, ['in_progress', 'submitted', 'blocked', 'timed_out']);
            $className = $student->schoolClass?->name ?? '-';

            if (! isset($classStatsMap[$className])) {
                $classStatsMap[$className] = [
                    'class_name' => $className,
                    'total' => 0,
                    'present' => 0,
                    'absent' => 0,
                ];
            }
            $classStatsMap[$className]['total']++;
            if ($hasAttended) {
                $classStatsMap[$className]['present']++;
            } else {
                $classStatsMap[$className]['absent']++;
            }

            $rows[] = [
                'no' => $index + 1,
                'student' => $student,
                'class_name' => $className,
                'room_name' => $sess->room_name ?? '-',
                'participant_number' => 'UJN-'.$student->nis.'-'.sprintf('%03d', $exam->id),
                'has_attended' => $hasAttended,
                'is_signed' => $isSigned,
                'signature_data' => $sess->attendance_signature_data,
                'signed_at' => $sess->attendance_signed_at?->format('H:i:s'),
                'session' => $sess,
            ];
        }

        ksort($classStatsMap);

        return array_merge([
            'school' => $this->getSchoolMetadata(),
            'exam' => $exam,
            'selectedClass' => $selectedClass,
            'selectedRoom' => $roomName,
            'availableRooms' => $availableRooms,
            'is_manual' => false,
            'rows' => $rows,
            'class_breakdown' => array_values($classStatsMap),
            'stats' => [
                'total' => count($rows),
                'present' => count(array_filter($rows, fn ($r) => $r['has_attended'])),
                'absent' => count(array_filter($rows, fn ($r) => ! $r['has_attended'])),
                'signed' => count(array_filter($rows, fn ($r) => $r['is_signed'])),
            ],
        ], $proctorInfo);
    }

    /**
     * Siapkan data untuk Cetak Berita Acara Pelaksanaan Ujian (BAP).
     */
    public function prepareBeritaAcaraData(
        CbtExam $exam,
        ?int $classId = null,
        ?string $roomName = null,
        bool $isManual = false,
        ?int $proctorId = null,
        ?string $proctorName = null
    ): array {
        $exam->loadMissing(['subject', 'teacher.user', 'classes']);

        $availableRooms = $this->getAvailableRooms($exam);
        $selectedClass = $classId ? SchoolClass::find($classId) : null;
        $hasRoomCol = Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name');
        $proctorInfo = $this->resolveProctorSelection(
            $proctorId,
            $proctorName,
            $roomName ?: ($availableRooms[0] ?? 'Ruang 01')
        );

        if ($isManual) {
            return array_merge([
                'school' => $this->getSchoolMetadata(),
                'exam' => $exam,
                'selectedClass' => $selectedClass,
                'selectedRoom' => $roomName ?: ($availableRooms[0] ?? 'Ruang 01'),
                'availableRooms' => $availableRooms,
                'is_manual' => true,
                'total_registered' => '......',
                'total_present' => '......',
                'total_absent' => '......',
                'absent_students' => [],
                'class_breakdown' => [],
            ], $proctorInfo);
        }

        $sessionQuery = $exam->sessions()->with(['student.schoolClass']);
        if ($hasRoomCol && $roomName) {
            $sessionQuery->where('room_name', $roomName);
        }
        if ($classId) {
            $sessionQuery->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        $sessions = collect();
        try {
            $sessions = $sessionQuery->get();
        } catch (\Throwable $e) {
            $fallbackQuery = $exam->sessions()->with(['student.schoolClass']);
            if ($classId) {
                $fallbackQuery->whereHas('student', function ($q) use ($classId) {
                    $q->where('class_id', $classId);
                });
            }
            $sessions = $fallbackQuery->get();
        }

        $presentList = [];
        $absentList = [];
        $classStatsMap = [];

        foreach ($sessions as $sess) {
            $student = $sess->student;
            if (! $student) {
                continue;
            }

            $isSubmittedOrOngoing = (bool) ($sess->attendance_validated ?? false)
                || ! empty($sess->attendance_signature_data)
                || in_array($sess->status, ['in_progress', 'submitted', 'blocked', 'timed_out']);

            $className = $student->schoolClass?->name ?? '-';
            if (! isset($classStatsMap[$className])) {
                $classStatsMap[$className] = [
                    'class_name' => $className,
                    'total' => 0,
                    'present' => 0,
                    'absent' => 0,
                ];
            }
            $classStatsMap[$className]['total']++;

            if ($isSubmittedOrOngoing) {
                $presentList[] = $student;
                $classStatsMap[$className]['present']++;
            } else {
                $absentList[] = $student;
                $classStatsMap[$className]['absent']++;
            }
        }

        ksort($classStatsMap);

        return array_merge([
            'school' => $this->getSchoolMetadata(),
            'exam' => $exam,
            'selectedClass' => $selectedClass,
            'selectedRoom' => $roomName,
            'availableRooms' => $availableRooms,
            'is_manual' => false,
            'total_registered' => count($sessions),
            'total_present' => count($presentList),
            'total_absent' => count($absentList),
            'absent_students' => $absentList,
            'class_breakdown' => array_values($classStatsMap),
        ], $proctorInfo);
    }
}
