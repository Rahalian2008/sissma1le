<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\QuranTahfidzRecord;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\DisciplineAutomationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QuranTahfidzController extends Controller
{
    /**
     * Cek apakah user berwenang menginput/mengelola setoran hafalan
     * (Wali Kelas, Koordinator Keagamaan, Guru PAI, Admin, Super Admin)
     */
    protected function checkAuthorizedExaminer(): void
    {
        $user = Auth::user();
        $isAuthorized = $user?->canManageTahfidz();

        if (! $isAuthorized) {
            abort(403, 'Akses ditolak: Form input setoran hanya dapat diakses oleh akun Wali Kelas atau Koordinator Keagamaan yang terotentikasi.');
        }
    }

    /**
     * Resolusi data siswa yang terkait dengan user (siswa, sekretaris kelas, atau orang tua)
     */
    protected function resolveStudentForUser(?User $user): ?Student
    {
        if (! $user) {
            return null;
        }

        if ($user->isStudent()) {
            return $user->student ?? Student::where('user_id', $user->id)->first();
        }

        if ($user->isParent()) {
            return $user->parentProfile?->student
                ?? Student::whereHas('parents', fn ($q) => $q->where('user_id', $user->id))->first();
        }

        return null;
    }

    /**
     * Cek apakah user berwenang melihat data semua siswa atau terbatas pada diri/anaknya
     * (Role siswa, sekretaris kelas, dan orang tua)
     */
    protected function isRestrictedToSingleStudent(?User $user): bool
    {
        if (! $user) {
            return true;
        }

        return ($user->isStudent() || $user->isParent())
            && ! $user->canManageTahfidz()
            && ! $user->hasAnyRole(['admin', 'super_admin', 'kepala_sekolah', 'guru', 'wali_kelas', 'koordinator_keagamaan']);
    }

    /**
     * Daftar Riwayat & Manajemen Setoran Tahfidz
     * Untuk siswa, sekretaris kelas, dan orang tua langsung menampilkan laporan hafalan siswa terkait.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        // Pada akun siswa, role sekretaris kelas, dan orang tua:
        // menu Kontrol Tahfidz langsung menampilkan laporan progres penyelesaian hafalan siswa tersebut
        if ($this->isRestrictedToSingleStudent($user)) {
            $student = $this->resolveStudentForUser($user);

            if (! $student) {
                return view('tahfidz.student_not_linked', compact('user'));
            }

            return $this->student($student);
        }

        $role = $user->role ?? 'guest';
        $isHomeroom = $user->hasRole('wali_kelas');
        $homeroomClass = $isHomeroom ? $user->teacher?->homeroomClass : null;
        $homeroomGrade = $homeroomClass ? QuranTahfidzRecord::normalizeGrade($homeroomClass->grade ?? $homeroomClass->name) : null;

        $selectedClassId = $request->query('class_id');
        $selectedStudentId = $request->query('student_id');
        $search = $request->query('search');
        $surahFilter = $request->query('surah');

        // Akun Wali Kelas bisa melihat semua kelas seperti admin, tetapi kita biarkan $classes berisi semua kelas
        $classes = SchoolClass::orderBy('name')->get();
        if ($selectedClassId && ! $classes->contains('id', (int) $selectedClassId)) {
            $selectedClassId = null;
        }
        $allSurahs = QuranTahfidzRecord::getJuz30Surahs();
        $surahs = ($isHomeroom && $homeroomGrade)
            ? QuranTahfidzRecord::getSurahsByGrade($homeroomGrade)
            : $allSurahs;

        // Siswa untuk filter dropdown / manajemen kelas (otomatis kelas binaan jika Wali Kelas)
        $classStudents = collect();
        $targetClassIdForStudents = $selectedClassId ?: ($isHomeroom && $homeroomClass ? $homeroomClass->id : null);
        if ($targetClassIdForStudents) {
            $classStudents = Student::where('class_id', $targetClassIdForStudents)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        $query = QuranTahfidzRecord::with(['student.schoolClass', 'examiner'])
            ->when($selectedClassId, fn ($q) => $q->where('class_id', $selectedClassId))
            ->when($selectedStudentId, fn ($q) => $q->where('student_id', $selectedStudentId))
            ->when($surahFilter, fn ($q) => $q->where('surah_name', $surahFilter))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('surah_name', 'like', "%{$search}%")
                        ->orWhere('ayat_range', 'like', "%{$search}%")
                        ->orWhere('evaluation_notes', 'like', "%{$search}%")
                        ->orWhereHas('student', fn ($s) => $s->where('name', 'like', "%{$search}%")->orWhere('initials', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%")->orWhere('nisn', 'like', "%{$search}%"));
                });
            });

        // Removed isolation based on $isHomeroom since they have admin view

        $records = $query->orderByDesc('deposit_date')->orderByDesc('deposit_time')->paginate(20)->withQueryString();

        // Global Statistik (Selalu dihitung untuk Admin View)
        $globalTotalSetoran = QuranTahfidzRecord::count();
        $globalTotalLulus = QuranTahfidzRecord::where('overall_grade', 'Lulus')->count();
        $globalTotalMengulang = QuranTahfidzRecord::where('overall_grade', 'Mengulang')->count();
        $globalDistinctStudents = QuranTahfidzRecord::distinct('student_id')->count('student_id');

        // Statistik Wali Kelas
        if ($isHomeroom && $homeroomClass) {
            $baseStatQuery = QuranTahfidzRecord::where('class_id', $homeroomClass->id)
                ->when($homeroomGrade, fn ($q) => $q->whereIn('surah_number', array_keys($surahs)));
            $totalSetoran = (clone $baseStatQuery)->count();
            $totalLulus = (clone $baseStatQuery)->where('overall_grade', 'Lulus')->count();
            $totalMengulang = (clone $baseStatQuery)->where('overall_grade', 'Mengulang')->count();
            $distinctStudents = (clone $baseStatQuery)->distinct('student_id')->count('student_id');
        } else {
            $totalSetoran = $globalTotalSetoran;
            $totalLulus = $globalTotalLulus;
            $totalMengulang = $globalTotalMengulang;
            $distinctStudents = $globalDistinctStudents;
        }

        // Rangkuman progres setor hafalan per siswa kelas (memakai rumus analisis ayat tunggal agar konsisten dengan Laporan Rekap)
        $studentProgressList = [];
        if ($isHomeroom && $homeroomClass) {
            $classRecords = QuranTahfidzRecord::whereIn('student_id', $classStudents->pluck('id'))->get();
            $groupedRecords = $classRecords->groupBy('student_id');

            foreach ($classStudents as $st) {
                $stRecords = $groupedRecords->get($st->id, collect());
                $stAnalysis = QuranTahfidzRecord::getStudentJuz30Analysis(
                    $st,
                    $homeroomGrade,
                    null,
                    null,
                    $stRecords
                );

                $latestRecord = $stRecords->sortByDesc('deposit_date')->sortByDesc('deposit_time')->first();

                $studentProgressList[] = [
                    'student' => $st,
                    'passed_count' => $stAnalysis['total_completed_surahs'],
                    'in_installment_count' => $stAnalysis['total_in_installment_surahs'],
                    'total_target' => $stAnalysis['total_surahs'],
                    'completed_ayat' => $stAnalysis['total_completed_ayat'],
                    'target_ayat' => $stAnalysis['total_target_ayat'],
                    'percentage' => $stAnalysis['overall_percentage'],
                    'latest_record' => $latestRecord,
                    'is_complete' => $stAnalysis['total_pending_ayat'] === 0 && $stAnalysis['total_target_ayat'] > 0,
                ];
            }
        }

        $defaultRecapStartDate = $this->resolveDefaultReportStartDate();

        return view('tahfidz.index', compact(
            'records',
            'classes',
            'classStudents',
            'selectedClassId',
            'selectedStudentId',
            'search',
            'surahFilter',
            'surahs',
            'totalSetoran',
            'totalLulus',
            'totalMengulang',
            'distinctStudents',
            'globalTotalSetoran',
            'globalTotalLulus',
            'globalTotalMengulang',
            'globalDistinctStudents',
            'isHomeroom',
            'homeroomClass',
            'homeroomGrade',
            'studentProgressList',
            'defaultRecapStartDate'
        ));
    }

    /**
     * Form Input Setoran Hafalan Baru
     * HANYA DAPAT DIAKSES OLEH WALI KELAS / KOORDINATOR KEAGAMAAN / GURU / ADMIN
     */
    public function create(Request $request): View
    {
        $this->checkAuthorizedExaminer();

        $user = Auth::user();
        $isHomeroom = $user->role === 'wali_kelas';
        $homeroomClass = $isHomeroom ? $user->teacher?->homeroomClass : null;
        $homeroomGrade = $homeroomClass ? QuranTahfidzRecord::normalizeGrade($homeroomClass->grade ?? $homeroomClass->name) : null;

        if ($isHomeroom && $homeroomClass) {
            $selectedClassId = $homeroomClass->id;
            $classes = collect([$homeroomClass]);
        } else {
            $classes = SchoolClass::orderBy('name')->get();
            $selectedClassId = $request->query('class_id');
        }

        $studentsQuery = Student::with('schoolClass')->where('is_active', true);
        if ($selectedClassId) {
            $studentsQuery->where('class_id', $selectedClassId);
        }
        $students = $studentsQuery->orderBy('name')->get();

        $selectedStudent = $request->query('student_id') ? Student::with('schoolClass')->find($request->query('student_id')) : null;
        if ($isHomeroom && $homeroomClass && $selectedStudent && $selectedStudent->class_id !== $homeroomClass->id) {
            $selectedStudent = null;
        }

        if ($isHomeroom && $homeroomGrade) {
            // Untuk Wali Kelas: Nama surat yang tampil HANYA surat yang sesuai dengan kelasnya
            $surahs = QuranTahfidzRecord::getSurahsByGrade($homeroomGrade);
            $groupedSurahs = [
                $homeroomGrade => [
                    'label' => 'Target Kelas '.$homeroomGrade,
                    'grade' => $homeroomGrade,
                    'surahs' => $surahs,
                ],
            ];
            $studentGrade = $homeroomGrade;
        } else {
            $surahs = QuranTahfidzRecord::getJuz30Surahs();
            $groupedSurahs = QuranTahfidzRecord::getSurahsGroupedByGrade();
            $studentGrade = $selectedStudent?->getNormalizedGrade();
        }

        $defaultExaminerName = $user->teacher?->name ?: $user->name;

        return view('tahfidz.create', compact(
            'classes',
            'students',
            'selectedClassId',
            'selectedStudent',
            'surahs',
            'groupedSurahs',
            'studentGrade',
            'defaultExaminerName',
            'isHomeroom',
            'homeroomClass',
            'homeroomGrade'
        ));
    }

    /**
     * Simpan Data Setoran Hafalan
     */
    public function store(Request $request): RedirectResponse
    {
        $this->checkAuthorizedExaminer();

        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'surah_number' => ['required', 'integer', 'min:78', 'max:114'],
            'ayat_range' => ['nullable', 'string', 'max:100'],
            'start_ayah' => ['nullable', 'integer', 'min:1', 'max:286'],
            'end_ayah' => ['nullable', 'integer', 'min:1', 'max:286'],
            'ayat_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'makhraj' => ['required', 'in:Sangat Baik,Baik,Cukup,Mengulang'],
            'tajwid' => ['required', 'in:Sangat Baik,Baik,Cukup,Mengulang'],
            'kelancaran' => ['required', 'in:Sangat Baik,Baik,Cukup,Mengulang'],
            'overall_grade' => ['required', 'in:Lulus,Mengulang'],
            'evaluation_notes' => ['nullable', 'string', 'max:1000'],
            'deposit_date' => ['required', 'date'],
            'deposit_time' => ['required', 'string'],
            'examiner_name' => ['required', 'string', 'max:150'],
        ]);

        $student = Student::with('schoolClass')->findOrFail($validated['student_id']);
        $user = Auth::user();
        $isHomeroom = $user->hasRole('wali_kelas') && ! $user->hasAnyRole(['admin', 'super_admin', 'koordinator_keagamaan']);
        $homeroomClass = $isHomeroom ? $user->teacher?->homeroomClass : null;
        if ($isHomeroom && $homeroomClass && $student->class_id !== $homeroomClass->id) {
            return back()->with('error', "Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat menginput setoran hafalan untuk siswa kelas binaan Anda.")->withInput();
        }
        $surahs = QuranTahfidzRecord::getJuz30Surahs();
        $surahInfo = $surahs[$validated['surah_number']] ?? null;
        $surahName = $surahInfo ? $surahInfo['name'] : 'Surat Ke-'.$validated['surah_number'];
        $totalSurahAyah = (int) ($surahInfo['total_ayah'] ?? 40);

        // Dukungan sistem setoran cicilan (angsuran ayat)
        $startAyah = $request->filled('start_ayah') ? (int) $request->input('start_ayah') : null;
        $endAyah = $request->filled('end_ayah') ? (int) $request->input('end_ayah') : null;

        $ayatRange = trim($validated['ayat_range'] ?? '');
        if (empty($ayatRange) && $startAyah !== null) {
            if ($endAyah !== null && $endAyah !== $startAyah) {
                $minAyah = min($startAyah, $endAyah);
                $maxAyah = max($startAyah, $endAyah);
                $ayatRange = "Ayat {$minAyah} s.d. {$maxAyah}";
            } else {
                $ayatRange = "Ayat {$startAyah}";
            }
        }

        if (empty($ayatRange)) {
            $ayatRange = "Ayat 1 s.d. {$totalSurahAyah}";
        }

        $ayatCount = $request->filled('ayat_count') ? (int) $request->input('ayat_count') : null;
        if (! $ayatCount) {
            if ($startAyah !== null && $endAyah !== null) {
                $ayatCount = abs($endAyah - $startAyah) + 1;
            } else {
                $parsed = QuranTahfidzRecord::parseAyatRange($ayatRange, $totalSurahAyah);
                if (! empty($parsed)) {
                    $ayatCount = count($parsed);
                } elseif (preg_match('/(?:s\.d\.|-)\s*(\d+)/i', $ayatRange, $matches)) {
                    $ayatCount = (int) $matches[1];
                } elseif ($surahInfo) {
                    $ayatCount = $totalSurahAyah;
                }
            }
        }

        $user = Auth::user();

        $record = QuranTahfidzRecord::create([
            'student_id' => $student->id,
            'class_id' => $student->class_id,
            'juz' => 30,
            'surah_number' => $validated['surah_number'],
            'surah_name' => $surahName,
            'ayat_range' => $ayatRange,
            'ayat_count' => $ayatCount,
            'makhraj' => $validated['makhraj'],
            'tajwid' => $validated['tajwid'],
            'kelancaran' => $validated['kelancaran'],
            'overall_grade' => $validated['overall_grade'],
            'evaluation_notes' => $validated['evaluation_notes'] ?? null,
            'deposit_date' => $validated['deposit_date'],
            'deposit_time' => $validated['deposit_time'],
            'examiner_id' => $user->id,
            'examiner_name' => $validated['examiner_name'],
        ]);

        if (($record->ayat_count ?? 0) >= 20) {
            app(DisciplineAutomationService::class)->recordTahfidzAchievement($record);
        }

        AuditLog::log('TAHFIDZ_DEPOSIT_RECORDED', 'QuranTahfidzRecord', $record->id, null, [
            'student' => $student->name,
            'surah' => $surahName,
            'ayat_count' => $ayatCount,
            'ayat_range' => $ayatRange,
            'grade' => $validated['overall_grade'],
        ]);

        return redirect()->route('tahfidz.student', $student->id)
            ->with('success', "Setoran hafalan Surat {$surahName} ({$ayatRange}, {$ayatCount} Ayat) untuk siswa {$student->name} berhasil dicatat!");
    }

    /**
     * Buku Kontrol Digital Siswa (Digital Tahfidz Progress Card Juz 30)
     * Untuk siswa, sekretaris kelas, dan orang tua: hanya dapat melihat data siswa bersangkutan.
     */
    public function student(Student $student): View|RedirectResponse
    {
        $user = Auth::user();

        // Validasi akses privat bagi akun siswa, sekretaris kelas, atau orang tua
        if ($this->isRestrictedToSingleStudent($user)) {
            $allowedStudent = $this->resolveStudentForUser($user);

            if (! $allowedStudent) {
                return view('tahfidz.student_not_linked', compact('user'));
            }

            // Jika mencoba membuka profil siswa lain, arahkan ke data miliknya sendiri
            if ($allowedStudent->id !== $student->id) {
                return redirect()->route('tahfidz.student', $allowedStudent->id);
            }
        }

        // Validasi akses wali kelas: hanya siswa kelas binaannya
        if ($user->hasRole('wali_kelas') && ! $user->hasAnyRole(['admin', 'super_admin', 'koordinator_keagamaan'])) {
            $homeroomClass = $user->teacher?->homeroomClass;
            if ($homeroomClass && $student->class_id !== $homeroomClass->id) {
                abort(403, "Akses ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat mengakses data siswa kelas binaan Anda.");
            }
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'user']);
        $viewData = $this->buildStudentControlViewData($student, true);
        $isOwnReport = $this->isRestrictedToSingleStudent($user);

        return view('tahfidz.student', array_merge($viewData, [
            'student' => $student,
            'isOwnReport' => $isOwnReport,
        ]));
    }

    /**
     * Cetak Kartu Buku Kontrol Digital Siswa (Juz 30)
     */
    public function printStudent(Student $student): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->hasRole('siswa') || $user->role === 'siswa') {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mencetak dokumen.');
        }

        // Validasi akses cetak privat bagi akun siswa, sekretaris kelas, atau orang tua
        if ($this->isRestrictedToSingleStudent($user)) {
            $allowedStudent = $this->resolveStudentForUser($user);

            if (! $allowedStudent) {
                return view('tahfidz.student_not_linked', compact('user'));
            }

            if ($allowedStudent->id !== $student->id) {
                return redirect()->route('tahfidz.print_student', $allowedStudent->id);
            }
        }

        // Validasi akses wali kelas: hanya siswa kelas binaannya
        if ($user->hasRole('wali_kelas') && ! $user->hasAnyRole(['admin', 'super_admin', 'koordinator_keagamaan'])) {
            $homeroomClass = $user->teacher?->homeroomClass;
            if ($homeroomClass && $student->class_id !== $homeroomClass->id) {
                abort(403, "Akses ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat mencetak data siswa kelas binaan Anda.");
            }
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'user']);
        $viewData = $this->buildStudentControlViewData($student, false);

        $school = SchoolSetting::allAsAssoc();
        $headmasterName = SchoolSetting::get('headmaster_name') ?: ($school['headmaster_name'] ?? 'Drs. H. Ahmad Sudrajat, M.Pd.');
        $headmasterNip = SchoolSetting::get('headmaster_nip') ?: ($school['headmaster_nip'] ?? '-');

        return view('tahfidz.print_student', array_merge($viewData, [
            'student' => $student,
            'school' => $school,
            'headmasterName' => $headmasterName,
            'headmasterNip' => $headmasterNip,
        ]));
    }

    /**
     * Susun data progres kartu kendali siswa menggunakan QuranTahfidzRecord::getStudentJuz30Analysis
     * agar hitungan surat tuntas dan ayat setor 100% konsisten dengan Laporan Rekap & Cicilan.
     *
     * @return array<string, mixed>
     */
    protected function buildStudentControlViewData(Student $student, bool $sortLatestFirst = true): array
    {
        $surahs = QuranTahfidzRecord::getJuz30Surahs();
        $recordsQuery = $student->tahfidzRecords()->with('examiner');
        if ($sortLatestFirst) {
            $recordsQuery->orderByDesc('deposit_date')->orderByDesc('deposit_time');
        } else {
            $recordsQuery->orderBy('deposit_date')->orderBy('deposit_time');
        }
        $records = $recordsQuery->get();

        $studentGrade = $student->getNormalizedGrade() ?: 'X';
        $allJuzAnalysis = QuranTahfidzRecord::getStudentJuz30Analysis($student, 'all', null, null, $records);
        $gradeAnalysis = QuranTahfidzRecord::getStudentJuz30Analysis($student, $studentGrade, null, null, $records);

        $surahStatus = [];
        foreach ($surahs as $num => $s) {
            $surahRecords = $records->where('surah_number', $num);
            $latestForSurah = $sortLatestFirst ? $surahRecords->first() : $surahRecords->last();
            $passedRecord = $surahRecords->firstWhere('overall_grade', 'Lulus');
            $detail = $allJuzAnalysis['surah_details'][$num] ?? null;

            $isTuntas = ($detail['status'] ?? '') === 'SELESAI';
            $isInstallment = ($detail['status'] ?? '') === 'SEDANG_DICICIL';
            $hasDeposited = $surahRecords->isNotEmpty();

            $surahStatus[$num] = [
                'has_deposited' => $hasDeposited,
                'is_lulus' => $isTuntas,
                'is_installment' => $isInstallment,
                'completed_ayat' => (int) ($detail['completed_count'] ?? 0),
                'pending_ayat' => (int) ($detail['pending_count'] ?? (int) ($s['total_ayah'] ?? 0)),
                'completed_verses_text' => $detail['completed_verses_text'] ?? '-',
                'latest' => $latestForSurah,
                'passed' => $passedRecord,
                'deposit_count' => $surahRecords->count(),
                'records' => $surahRecords,
            ];
        }

        $totalSurahs = count($surahs);
        $completedSurahs = $allJuzAnalysis['total_completed_surahs'];
        $mengulangSurahs = collect($surahStatus)->where('has_deposited', true)->where('is_lulus', false)->count();
        $belumSetorSurahs = $totalSurahs - collect($surahStatus)->where('has_deposited', true)->count();
        $completionPercentage = $totalSurahs > 0 ? round(($completedSurahs / $totalSurahs) * 100, 1) : 0;

        $groupedSurahs = QuranTahfidzRecord::getSurahsGroupedByGrade();
        $targetGradeSurahs = QuranTahfidzRecord::getSurahsByGrade($studentGrade);
        $targetGradeTotal = $gradeAnalysis['total_surahs'];
        $targetGradeCompleted = $gradeAnalysis['total_completed_surahs'];
        $targetGradeInstallment = $gradeAnalysis['total_in_installment_surahs'];
        $targetGradeMengulang = 0;
        $targetGradeBelumSetor = 0;

        foreach ($targetGradeSurahs as $num => $s) {
            if (! empty($surahStatus[$num]['is_lulus'])) {
                continue;
            }
            if (! empty($surahStatus[$num]['has_deposited'])) {
                $targetGradeMengulang++;
            } else {
                $targetGradeBelumSetor++;
            }
        }

        $targetGradeTotalAyat = $gradeAnalysis['total_target_ayat'];
        $targetGradeCompletedAyat = $gradeAnalysis['total_completed_ayat'];
        $targetGradePercentage = $targetGradeTotal > 0 ? round(($targetGradeCompleted / $targetGradeTotal) * 100, 1) : 0;
        $targetGradeAyatPercentage = $gradeAnalysis['overall_percentage'];

        return compact(
            'surahs',
            'records',
            'surahStatus',
            'completedSurahs',
            'mengulangSurahs',
            'belumSetorSurahs',
            'totalSurahs',
            'completionPercentage',
            'studentGrade',
            'groupedSurahs',
            'targetGradeSurahs',
            'targetGradeTotal',
            'targetGradeCompleted',
            'targetGradeInstallment',
            'targetGradeMengulang',
            'targetGradeBelumSetor',
            'targetGradePercentage',
            'targetGradeTotalAyat',
            'targetGradeCompletedAyat',
            'targetGradeAyatPercentage'
        );
    }

    /**
     * Laporan Rekapitulasi Tahfidz
     */
    public function report(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        // Akun siswa, sekretaris kelas, dan orang tua diarahkan ke laporan hafalan mereka
        if ($this->isRestrictedToSingleStudent($user)) {
            return redirect()->route('tahfidz.index');
        }

        $scope = $this->resolveClassScopeForUser(
            $user,
            $request->filled('class_id') ? (int) $request->query('class_id') : null
        );
        $isWaliKelas = $scope['isWaliKelas'];
        $classes = $scope['classes'];
        $selectedClassId = $scope['selectedClassId'];

        $defaultStartDate = $this->resolveDefaultReportStartDate();
        $startDate = $this->normalizeDateParam($request->query('start_date'), $defaultStartDate);
        $endDate = $this->normalizeDateParam($request->query('end_date'), Carbon::today()->toDateString());
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $gradeFilter = $request->query('grade');
        $targetGrade = $request->query('target_grade', 'auto');
        $recapStatus = $request->query('recap_status', 'lulus');
        $viewMode = $request->query('mode', 'recap');

        $query = QuranTahfidzRecord::with(['student.schoolClass', 'examiner'])
            ->whereDate('deposit_date', '>=', $startDate)
            ->whereDate('deposit_date', '<=', $endDate)
            ->whereHas('student', function ($s) use ($selectedClassId) {
                $s->where('is_active', true)
                    ->when($selectedClassId, fn ($q) => $q->where('class_id', $selectedClassId));
            })
            ->when($gradeFilter, fn ($q) => $q->where('overall_grade', $gradeFilter));

        $records = $query->orderByDesc('deposit_date')->orderByDesc('deposit_time')->paginate(25)->withQueryString();

        $selectedClass = $selectedClassId ? SchoolClass::find($selectedClassId) : null;

        $baseStatsQuery = QuranTahfidzRecord::whereDate('deposit_date', '>=', $startDate)
            ->whereDate('deposit_date', '<=', $endDate)
            ->whereHas('student', function ($s) use ($selectedClassId) {
                $s->where('is_active', true)
                    ->when($selectedClassId, fn ($q) => $q->where('class_id', $selectedClassId));
            });

        $stats = [
            'total' => (clone $baseStatsQuery)->count(),
            'lulus' => (clone $baseStatsQuery)->where('overall_grade', 'Lulus')->count(),
            'mengulang' => (clone $baseStatsQuery)->where('overall_grade', 'Mengulang')->count(),
            'students_count' => (clone $baseStatsQuery)->distinct('student_id')->count('student_id'),
        ];

        $recapBundle = $this->buildStudentRecapRows($selectedClassId ? (int) $selectedClassId : null, $startDate, $endDate, $targetGrade, $recapStatus === 'all');

        return view('tahfidz.report', compact(
            'classes',
            'isWaliKelas',
            'selectedClass',
            'selectedClassId',
            'startDate',
            'endDate',
            'gradeFilter',
            'targetGrade',
            'recapStatus',
            'viewMode',
            'records',
            'stats',
            'recapBundle'
        ));
    }

    /**
     * Cetak Berkas Dokumen Laporan Rekapitulasi Tahfidz (Format A4 / F4 KOP Resmi)
     */
    public function printReport(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->hasRole('siswa') || $user->role === 'siswa') {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mencetak dokumen.');
        }

        // Akun siswa, sekretaris kelas, dan orang tua diarahkan ke laporan hafalan mereka
        if ($this->isRestrictedToSingleStudent($user)) {
            return redirect()->route('tahfidz.index');
        }

        $scope = $this->resolveClassScopeForUser(
            $user,
            $request->filled('class_id') ? (int) $request->query('class_id') : null
        );
        $isWaliKelas = $scope['isWaliKelas'];
        $classes = $scope['classes'];
        $selectedClassId = $scope['selectedClassId'];

        $defaultStartDate = $this->resolveDefaultReportStartDate();
        $startDate = $this->normalizeDateParam($request->query('start_date'), $defaultStartDate);
        $endDate = $this->normalizeDateParam($request->query('end_date'), Carbon::today()->toDateString());
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $gradeFilter = $request->query('grade');
        $targetGrade = $request->query('target_grade', 'auto');
        $recapStatus = $request->query('recap_status', 'lulus');
        $printMode = $request->query('mode', 'recap');
        $orientation = strtolower((string) $request->query('orientation', $printMode === 'recap' ? 'landscape' : 'portrait'));
        if (! in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'landscape';
        }

        $query = QuranTahfidzRecord::with(['student.schoolClass', 'examiner'])
            ->whereDate('deposit_date', '>=', $startDate)
            ->whereDate('deposit_date', '<=', $endDate)
            ->whereHas('student', function ($s) use ($selectedClassId) {
                $s->where('is_active', true)
                    ->when($selectedClassId, fn ($q) => $q->where('class_id', $selectedClassId));
            })
            ->when($gradeFilter, fn ($q) => $q->where('overall_grade', $gradeFilter));

        $records = $query->orderBy('deposit_date')->orderBy('deposit_time')->get();

        $selectedClass = $selectedClassId ? SchoolClass::with('homeroomTeacher')->find($selectedClassId) : null;
        $school = SchoolSetting::allAsAssoc();
        $headmasterName = SchoolSetting::get('headmaster_name') ?: ($school['headmaster_name'] ?? 'Drs. H. Ahmad Sudrajat, M.Pd.');
        $headmasterNip = SchoolSetting::get('headmaster_nip') ?: ($school['headmaster_nip'] ?? '-');

        $stats = [
            'total' => $records->count(),
            'lulus' => $records->where('overall_grade', 'Lulus')->count(),
            'mengulang' => $records->where('overall_grade', 'Mengulang')->count(),
            'students_count' => $records->pluck('student_id')->unique()->count(),
        ];

        $recapBundle = $this->buildStudentRecapRows($selectedClassId ? (int) $selectedClassId : null, $startDate, $endDate, $targetGrade, $recapStatus === 'all');

        return view('tahfidz.print_report', compact(
            'classes',
            'selectedClass',
            'selectedClassId',
            'startDate',
            'endDate',
            'targetGrade',
            'recapStatus',
            'printMode',
            'orientation',
            'isWaliKelas',
            'records',
            'school',
            'headmasterName',
            'headmasterNip',
            'stats',
            'recapBundle'
        ));
    }

    /**
     * Resolusi daftar rombel kelas dan class_id terpilih berdasarkan hak akses peran user.
     *
     * @return array{classes: Collection<int, SchoolClass>, selectedClassId: ?int, isWaliKelas: bool}
     */
    protected function resolveClassScopeForUser(User $user, ?int $requestedClassId): array
    {
        if (! $user->hasAnyRole(['admin', 'super_admin', 'kepala_sekolah', 'koordinator_keagamaan'])) {
            $hasWaliRole = $user->hasRole('wali_kelas') || $user->role === 'wali_kelas';
            $isPureOrActiveWali = $user->active_role === 'wali_kelas' || count($user->all_roles) <= 1;

            if ($hasWaliRole && $isPureOrActiveWali) {
                $homeroomClasses = $user->getHomeroomClasses();
                if ($homeroomClasses->isNotEmpty()) {
                    $selectedClassId = ($requestedClassId && $homeroomClasses->contains('id', $requestedClassId))
                        ? $requestedClassId
                        : $homeroomClasses->first()?->id;

                    return [
                        'classes' => $homeroomClasses,
                        'selectedClassId' => $selectedClassId,
                        'isWaliKelas' => true,
                    ];
                }
            }
        }

        $classes = SchoolClass::orderBy('name')->get();
        $selectedClassId = ($requestedClassId && $classes->contains('id', $requestedClassId))
            ? $requestedClassId
            : null;

        return [
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'isWaliKelas' => false,
        ];
    }

    /**
     * Tentukan tanggal awal default laporan rekap (awal Tahun Ajaran aktif / setoran terawal)
     * agar saat laporan pertama kali dibuka, angkanya sinkron dengan Progres Setoran Hafalan.
     */
    protected function resolveDefaultReportStartDate(): string
    {
        $activeYearStart = AcademicYear::where('is_active', true)->value('start_date');
        $earliestDeposit = QuranTahfidzRecord::min('deposit_date');

        $candidates = array_filter([
            $activeYearStart ? Carbon::parse($activeYearStart)->toDateString() : null,
            $earliestDeposit ? Carbon::parse($earliestDeposit)->toDateString() : null,
        ]);

        if (! empty($candidates)) {
            return min($candidates);
        }

        return Carbon::today()->startOfYear()->toDateString();
    }

    protected function normalizeDateParam(?string $value, string $fallback): string
    {
        if (empty($value)) {
            return $fallback;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /**
     * Susun rekapitulasi capaian surat & jumlah ayat per siswa pada rentang tanggal kustom.
     *
     * @return array{rows: array<int, array<string, mixed>>, summary: array<string, int|float>}
     */
    protected function buildStudentRecapRows(
        ?int $selectedClassId,
        string $startDate,
        string $endDate,
        string $targetGrade = 'auto',
        bool $includeMengulang = false
    ): array {
        $students = Student::with('schoolClass:id,name,grade')
            ->where('is_active', true)
            ->when($selectedClassId, fn ($q) => $q->where('class_id', $selectedClassId))
            ->orderBy('class_id')
            ->orderBy('name')
            ->get();

        $studentIds = $students->pluck('id')->all();

        $recordsByStudent = empty($studentIds)
            ? collect()
            : QuranTahfidzRecord::whereIn('student_id', $studentIds)
                ->whereDate('deposit_date', '>=', $startDate)
                ->whereDate('deposit_date', '<=', $endDate)
                ->orderBy('deposit_date')
                ->orderBy('deposit_time')
                ->get()
                ->groupBy('student_id');

        $rows = [];
        $sumCompletedAyat = 0;
        $sumPendingAyat = 0;
        $sumTargetAyat = 0;
        $studentsWithDeposits = 0;
        $studentsCompleted = 0;

        $normalizedTarget = ($targetGrade === 'all' || strtolower($targetGrade) === 'all')
            ? 'all'
            : QuranTahfidzRecord::normalizeGrade($targetGrade);

        foreach ($students as $student) {
            $gradeForStudent = $normalizedTarget ?: (QuranTahfidzRecord::normalizeGrade($student->getNormalizedGrade()) ?: 'X');
            $stRecords = $recordsByStudent->get($student->id, collect());
            $analysis = QuranTahfidzRecord::getStudentJuz30Analysis(
                $student,
                $gradeForStudent,
                $startDate,
                $endDate,
                $stRecords,
                $includeMengulang
            );

            $sumCompletedAyat += $analysis['total_completed_ayat'];
            $sumPendingAyat += $analysis['total_pending_ayat'];
            $sumTargetAyat += $analysis['total_target_ayat'];

            if ($analysis['total_completed_ayat'] > 0) {
                $studentsWithDeposits++;
            }
            if ($analysis['total_pending_ayat'] === 0 && $analysis['total_target_ayat'] > 0) {
                $studentsCompleted++;
            }

            $rows[] = [
                'student' => $student,
                'class_name' => $student->schoolClass?->name ?? $student->current_rombel ?? '-',
                'target_grade_label' => $analysis['target_grade_label'],
                'deposited_surahs_count' => count($analysis['deposited_surahs_list']),
                'pending_surahs_count' => count($analysis['pending_surahs_list']),
                'total_surahs' => $analysis['total_surahs'],
                'deposited_surahs_text' => $analysis['deposited_surahs_text'],
                'pending_surahs_text' => $analysis['pending_surahs_text'],
                'completed_ayat' => $analysis['total_completed_ayat'],
                'pending_ayat' => $analysis['total_pending_ayat'],
                'target_ayat' => $analysis['total_target_ayat'],
                'percentage' => $analysis['overall_percentage'],
            ];
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total_students' => count($rows),
                'students_with_deposits' => $studentsWithDeposits,
                'students_completed' => $studentsCompleted,
                'sum_completed_ayat' => $sumCompletedAyat,
                'sum_pending_ayat' => $sumPendingAyat,
                'sum_target_ayat' => $sumTargetAyat,
            ],
        ];
    }

    /**
     * Form Edit Catatan Setoran Hafalan (Koordinator Keagamaan, Wali Kelas, Guru, Admin)
     */
    public function edit(QuranTahfidzRecord $tahfidz): View
    {
        $user = Auth::user();
        if (! $user || ! $user->canManageTahfidz()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengubah data setoran.');
        }

        $isHomeroom = $user->role === 'wali_kelas';
        $homeroomClass = $isHomeroom ? $user->teacher?->homeroomClass : null;
        $homeroomGrade = $homeroomClass ? QuranTahfidzRecord::normalizeGrade($homeroomClass->grade ?? $homeroomClass->name) : null;

        $student = $tahfidz->student;
        if ($isHomeroom && $homeroomClass && $student && $student->class_id !== $homeroomClass->id) {
            abort(403, "Akses Ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat mengubah data siswa binaan Anda.");
        }

        $studentGrade = $student?->getNormalizedGrade() ?: $homeroomGrade;

        if ($isHomeroom && $homeroomGrade) {
            $surahs = QuranTahfidzRecord::getSurahsByGrade($homeroomGrade);
            if (! isset($surahs[$tahfidz->surah_number])) {
                $allSurahs = QuranTahfidzRecord::getJuz30Surahs();
                if (isset($allSurahs[$tahfidz->surah_number])) {
                    $surahs[$tahfidz->surah_number] = $allSurahs[$tahfidz->surah_number];
                }
            }
            $groupedSurahs = [
                $homeroomGrade => [
                    'label' => 'Target Kelas '.$homeroomGrade,
                    'grade' => $homeroomGrade,
                    'surahs' => $surahs,
                ],
            ];
        } else {
            $surahs = QuranTahfidzRecord::getJuz30Surahs();
            $groupedSurahs = QuranTahfidzRecord::getSurahsGroupedByGrade();
        }

        return view('tahfidz.edit', compact(
            'tahfidz',
            'student',
            'surahs',
            'groupedSurahs',
            'studentGrade',
            'isHomeroom',
            'homeroomClass',
            'homeroomGrade'
        ));
    }

    /**
     * Simpan Pembaruan Catatan Setoran Hafalan
     */
    public function update(Request $request, QuranTahfidzRecord $tahfidz): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->canManageTahfidz()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengubah data setoran.');
        }

        $student = $tahfidz->student;
        $isHomeroom = $user->role === 'wali_kelas';
        $homeroomClass = $isHomeroom ? $user->teacher?->homeroomClass : null;
        if ($isHomeroom && $homeroomClass && $student && $student->class_id !== $homeroomClass->id) {
            abort(403, "Akses Ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat mengubah data siswa binaan Anda.");
        }

        $validated = $request->validate([
            'surah_number' => ['required', 'integer', 'between:78,114'],
            'ayat_range' => ['nullable', 'string', 'max:100'],
            'start_ayah' => ['nullable', 'integer', 'min:1', 'max:286'],
            'end_ayah' => ['nullable', 'integer', 'min:1', 'max:286'],
            'ayat_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'makhraj' => ['required', 'in:Sangat Baik,Baik,Cukup,Mengulang'],
            'tajwid' => ['required', 'in:Sangat Baik,Baik,Cukup,Mengulang'],
            'kelancaran' => ['required', 'in:Sangat Baik,Baik,Cukup,Mengulang'],
            'overall_grade' => ['required', 'in:Lulus,Mengulang'],
            'evaluation_notes' => ['nullable', 'string', 'max:1000'],
            'deposit_date' => ['required', 'date'],
            'deposit_time' => ['nullable', 'date_format:H:i'],
            'examiner_name' => ['nullable', 'string', 'max:255'],
        ]);

        $surahs = QuranTahfidzRecord::getJuz30Surahs();
        $surahMeta = $surahs[$validated['surah_number']] ?? null;
        $surahName = $surahMeta ? $surahMeta['name'] : 'Surat Ke-'.$validated['surah_number'];
        $totalSurahAyah = (int) ($surahMeta['total_ayah'] ?? 40);

        // Dukungan sistem setoran cicilan (angsuran ayat)
        $startAyah = $request->filled('start_ayah') ? (int) $request->input('start_ayah') : null;
        $endAyah = $request->filled('end_ayah') ? (int) $request->input('end_ayah') : null;

        $ayatRange = trim($validated['ayat_range'] ?? '');
        if (empty($ayatRange) && $startAyah !== null) {
            if ($endAyah !== null && $endAyah !== $startAyah) {
                $minAyah = min($startAyah, $endAyah);
                $maxAyah = max($startAyah, $endAyah);
                $ayatRange = "Ayat {$minAyah} s.d. {$maxAyah}";
            } else {
                $ayatRange = "Ayat {$startAyah}";
            }
        }

        if (empty($ayatRange)) {
            $ayatRange = $tahfidz->ayat_range ?: "Ayat 1 s.d. {$totalSurahAyah}";
        }

        $ayatCount = $request->filled('ayat_count') ? (int) $request->input('ayat_count') : null;
        if (! $ayatCount) {
            if ($startAyah !== null && $endAyah !== null) {
                $ayatCount = abs($endAyah - $startAyah) + 1;
            } else {
                $parsed = QuranTahfidzRecord::parseAyatRange($ayatRange, $totalSurahAyah);
                if (! empty($parsed)) {
                    $ayatCount = count($parsed);
                } elseif (preg_match('/(?:s\.d\.|-)\s*(\d+)/i', $ayatRange, $matches)) {
                    $ayatCount = (int) $matches[1];
                } elseif ($surahMeta) {
                    $ayatCount = $totalSurahAyah;
                }
            }
        }

        $tahfidz->update([
            'surah_number' => $validated['surah_number'],
            'surah_name' => $surahName,
            'ayat_range' => $ayatRange,
            'ayat_count' => $ayatCount,
            'makhraj' => $validated['makhraj'],
            'tajwid' => $validated['tajwid'],
            'kelancaran' => $validated['kelancaran'],
            'overall_grade' => $validated['overall_grade'],
            'evaluation_notes' => $validated['evaluation_notes'] ?? null,
            'deposit_date' => $validated['deposit_date'],
            'deposit_time' => ! empty($validated['deposit_time']) ? $validated['deposit_time'].':00' : $tahfidz->deposit_time,
            'examiner_name' => $validated['examiner_name'] ?? Auth::user()->name,
        ]);

        if (($tahfidz->ayat_count ?? 0) >= 20) {
            app(DisciplineAutomationService::class)->recordTahfidzAchievement($tahfidz);
        }

        AuditLog::log('TAHFIDZ_RECORD_UPDATED', 'QuranTahfidzRecord', $tahfidz->id, null, [
            'student' => $tahfidz->student?->name,
            'surah' => $surahName,
            'ayat_count' => $ayatCount,
            'ayat_range' => $ayatRange,
            'grade' => $validated['overall_grade'],
            'updated_by' => Auth::user()->name,
        ]);

        return redirect()->route('tahfidz.student', $tahfidz->student_id)
            ->with('success', "Catatan setoran {$surahName} berhasil diperbarui.");
    }

    /**
     * Tampilan Indeks / Filter Laporan Kustom Progres Cicilan Hafalan Siswa
     */
    public function customProgressReport(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        // Akun siswa / orang tua langsung diarahkan ke laporan progres miliknya
        if ($this->isRestrictedToSingleStudent($user)) {
            $student = $this->resolveStudentForUser($user);
            if (! $student) {
                return view('tahfidz.student_not_linked', compact('user'));
            }

            return redirect()->route('tahfidz.student_custom_progress', $student->id);
        }

        $selectedClassId = $request->query('class_id');
        $selectedStudentId = $request->query('student_id');
        $search = $request->query('search');

        // Jika user langsung memilih satu siswa tertentu, redirect ke laporan progres detail siswa
        if ($selectedStudentId) {
            $targetStudent = Student::find($selectedStudentId);
            if ($targetStudent) {
                return redirect()->route('tahfidz.student_custom_progress', $targetStudent->id);
            }
        }

        $scope = $this->resolveClassScopeForUser(
            $user,
            $selectedClassId ? (int) $selectedClassId : null
        );
        $classes = $scope['classes'];
        $selectedClassId = $scope['selectedClassId'];

        $studentsQuery = Student::with(['schoolClass', 'tahfidzRecords'])
            ->where('is_active', true)
            ->when($selectedClassId, fn ($q) => $q->where('class_id', $selectedClassId))
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")->orWhere('nisn', 'like', "%{$search}%")));

        $students = $studentsQuery->orderBy('name')->paginate(20)->withQueryString();

        $selectedClass = $selectedClassId ? SchoolClass::find($selectedClassId) : null;
        $classGrade = $selectedClass ? QuranTahfidzRecord::normalizeGrade($selectedClass->grade ?? $selectedClass->name) : null;
        $activeGrade = $request->query('grade') ?: $classGrade;

        // Ringkasan analisis untuk setiap siswa pada halaman saat ini disesuaikan dengan tingkat kelas
        $studentAnalyses = [];
        foreach ($students as $student) {
            $studentGrade = $activeGrade ?: (QuranTahfidzRecord::normalizeGrade($student->getNormalizedGrade()) ?: 'X');
            $studentAnalyses[$student->id] = QuranTahfidzRecord::getStudentJuz30Analysis($student, $studentGrade);
        }

        // Info target kelas aktif
        $targetGradeInfo = null;
        if ($activeGrade) {
            $gradeSurahs = QuranTahfidzRecord::getSurahsByGrade($activeGrade);
            $targetGradeInfo = [
                'grade' => $activeGrade,
                'label' => 'Kelas '.$activeGrade,
                'total_surahs' => count($gradeSurahs),
                'total_ayat' => array_sum(array_column($gradeSurahs, 'total_ayah')),
            ];
        }

        return view('tahfidz.custom_progress_index', compact(
            'classes',
            'selectedClass',
            'selectedClassId',
            'search',
            'students',
            'studentAnalyses',
            'activeGrade',
            'targetGradeInfo'
        ));
    }

    /**
     * Laporan Kustom Detail Progres Cicilan Hafalan Siswa Sesuai Tingkat Kelas
     */
    public function studentProgressReport(Request $request, Student $student): View|RedirectResponse
    {
        $user = Auth::user();

        // Validasi akses privat bagi akun siswa / orang tua
        if ($this->isRestrictedToSingleStudent($user)) {
            $allowedStudent = $this->resolveStudentForUser($user);
            if (! $allowedStudent) {
                return view('tahfidz.student_not_linked', compact('user'));
            }
            if ($allowedStudent->id !== $student->id) {
                return redirect()->route('tahfidz.student_custom_progress', $allowedStudent->id);
            }
        }

        // Validasi akses wali kelas
        if ($user->hasRole('wali_kelas') && ! $user->hasAnyRole(['admin', 'super_admin', 'koordinator_keagamaan'])) {
            $homeroomClass = $user->teacher?->homeroomClass;
            if ($homeroomClass && $student->class_id !== $homeroomClass->id) {
                abort(403, "Akses ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat mengakses data siswa kelas binaan Anda.");
            }
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'user']);

        $gradeParam = $request->query('grade');
        $studentGrade = QuranTahfidzRecord::normalizeGrade($gradeParam ?? $student->getNormalizedGrade()) ?: 'X';
        $analysis = QuranTahfidzRecord::getStudentJuz30Analysis($student, $studentGrade);
        $records = $student->tahfidzRecords()->with('examiner')->orderByDesc('deposit_date')->orderByDesc('deposit_time')->get();

        return view('tahfidz.custom_progress', array_merge($analysis, [
            'student' => $student,
            'records' => $records,
            'studentGrade' => $studentGrade,
            'isOwnReport' => $this->isRestrictedToSingleStudent($user),
        ]));
    }

    /**
     * Cetak Laporan Kustom Detail Progres Cicilan Hafalan Siswa (Format A4 KOP Resmi SMAN 1 Lengkong)
     */
    public function printCustomProgressReport(Request $request, Student $student): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->hasRole('siswa') || $user->role === 'siswa') {
            abort(403, 'Akses Ditolak: Anda tidak memiliki izin untuk mencetak dokumen.');
        }

        if ($this->isRestrictedToSingleStudent($user)) {
            $allowedStudent = $this->resolveStudentForUser($user);
            if (! $allowedStudent) {
                return view('tahfidz.student_not_linked', compact('user'));
            }
            if ($allowedStudent->id !== $student->id) {
                return redirect()->route('tahfidz.print_custom_progress', $allowedStudent->id);
            }
        }

        if ($user->hasRole('wali_kelas') && ! $user->hasAnyRole(['admin', 'super_admin', 'koordinator_keagamaan'])) {
            $homeroomClass = $user->teacher?->homeroomClass;
            if ($homeroomClass && $student->class_id !== $homeroomClass->id) {
                abort(403, "Akses ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat mencetak data siswa kelas binaan Anda.");
            }
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'user']);

        $gradeParam = $request->query('grade');
        $studentGrade = QuranTahfidzRecord::normalizeGrade($gradeParam ?? $student->getNormalizedGrade()) ?: 'X';
        $analysis = QuranTahfidzRecord::getStudentJuz30Analysis($student, $studentGrade);
        $records = $student->tahfidzRecords()->with('examiner')->orderBy('deposit_date')->orderBy('deposit_time')->get();

        $school = SchoolSetting::allAsAssoc();
        $headmasterName = SchoolSetting::get('headmaster_name') ?: ($school['headmaster_name'] ?? 'Drs. H. Ahmad Sudrajat, M.Pd.');
        $headmasterNip = SchoolSetting::get('headmaster_nip') ?: ($school['headmaster_nip'] ?? '-');

        return view('tahfidz.print_custom_progress', array_merge($analysis, [
            'student' => $student,
            'records' => $records,
            'studentGrade' => $studentGrade,
            'school' => $school,
            'headmasterName' => $headmasterName,
            'headmasterNip' => $headmasterNip,
        ]));
    }

    /**
     * Hapus Data Setoran (Khusus Penguji / Koordinator Keagamaan / Admin)
     */
    public function destroy(QuranTahfidzRecord $tahfidz): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->canManageTahfidz()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menghapus data setoran.');
        }

        $student = $tahfidz->student;
        $isHomeroom = $user->role === 'wali_kelas';
        $homeroomClass = $isHomeroom ? $user->teacher?->homeroomClass : null;
        if ($isHomeroom && $homeroomClass && $student && $student->class_id !== $homeroomClass->id) {
            abort(403, "Akses Ditolak: Sebagai Wali Kelas {$homeroomClass->name}, Anda hanya dapat menghapus data siswa binaan Anda.");
        }

        $studentId = $tahfidz->student_id;
        $tahfidz->delete();

        return redirect()->route('tahfidz.student', $studentId)
            ->with('success', 'Catatan setoran hafalan berhasil dihapus.');
    }
}
