<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CourseClass;
use App\Models\Extracurricular;
use App\Models\KurnasCocurricularProject;
use App\Models\KurnasCocurricularScore;
use App\Models\KurnasCourseScore;
use App\Models\KurnasExtracurricularScore;
use App\Models\KurnasHomeroomRecord;
use App\Models\KurnasLearningGoal;
use App\Models\KurnasSetting;
use App\Models\KurnasSubjectCombine;
use App\Models\KurnasSubjectGroup;
use App\Models\KurnasTranscript;
use App\Models\LearningObjective;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\EraporBridgeService;
use App\Services\KbmScheduleService;
use App\Services\UserRoleSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RaporKurnasController extends Controller
{
    /**
     * Mendapatkan setting rapor kurnas aktif.
     */
    protected function getActiveSetting(): KurnasSetting
    {
        $setting = KurnasSetting::where('is_active', true)->first();

        if (! $setting) {
            $activeYear = AcademicYear::where('is_active', true)->first() ?? AcademicYear::latest('id')->first();
            $identity = SchoolIdentity::current();
            $headmasterName = $identity->headmaster_name
                ?: SchoolSetting::where('key', 'headmaster_name')->value('value')
                ?: 'Pian Sopian, S.Pd., M.M.Pd';
            $headmasterNip = $identity->headmaster_nip
                ?: SchoolSetting::where('key', 'headmaster_nip')->value('value')
                ?: '198009132008011005';
            $semesterVal = match (strtolower((string) ($activeYear?->semester ?? '1'))) {
                '2', 'genap' => '2',
                default => '1',
            };

            $setting = KurnasSetting::create([
                'academic_year_id' => $activeYear?->id,
                'semester' => $semesterVal,
                'is_active' => true,
                'is_locked' => false,
                'report_date' => Carbon::now()->addWeeks(2)->toDateString(),
                'report_place' => $identity->district ? str_replace('Kecamatan ', '', $identity->district) : 'Lengkong',
                'headmaster_name' => $headmasterName,
                'headmaster_nip' => $headmasterNip,
                'headmaster_signature' => $identity->signature_path,
                'school_stamp' => $identity->stamp_path,
                'school_logo' => $identity->logo_path ?: 'images/logo-sma1.png',
                'provincial_logo' => 'images/logo-jabar.png',
                'print_paper_size' => 'A4',
                'print_margin_top' => 15,
                'print_margin_right' => 15,
                'print_margin_bottom' => 15,
                'print_margin_left' => 15,
                'print_first_page' => 1,
                'headmaster_label' => 'Kepala Sekolah',
                'nip_label' => 'NIP.',
                'headmaster_signature_position' => 'left_parallel',
                'show_homeroom_name' => true,
                'cocurricular_mode' => 'kokurikuler_2025',
            ]);
        }

        return $setting;
    }

    /**
     * Cek apakah user adalah admin atau memiliki wewenang manajemen/referensi kurikulum.
     */
    protected function isCurriculumAdmin(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum() || $u->isKepalaSekolah() || $u->isOperator();
    }

    /**
     * Cek apakah user adalah pembina ekstrakurikuler.
     */
    protected function isExtracurricularCoordinator(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $u->isPembinaEkstra()
            || $u->hasAnyRole(['pembina_ekstra', 'pembina_ekstrakurikuler', 'ekstrakurikuler'])
            || (bool) $u->teacher?->ledExtracurriculars()->exists()
            || (bool) $u->teacher?->extracurriculars()->exists();
    }

    /**
     * Cek hak akses mencetak dokumen rapor peserta didik tertentu.
     */
    protected function canPrintStudentReport(?User $user, Student $student): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isCurriculumAdmin($user) || $this->isCounselorTeacher($user)) {
            return true;
        }

        if ($user->teacher && $student->schoolClass && $student->schoolClass->homeroom_teacher_id === $user->teacher->id) {
            return true;
        }

        if ($user->student && $user->student->id === $student->id) {
            return true;
        }

        if ($user->parentProfile && $user->parentProfile->student_id === $student->id) {
            return true;
        }

        return false;
    }

    /**
     * Cek hak akses mencetak leger / dokumen tingkat kelas.
     */
    protected function canAccessClassReport(?User $user, SchoolClass $schoolClass): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->isCurriculumAdmin($user) || $this->isCounselorTeacher($user)) {
            return true;
        }

        return $user->teacher && $schoolClass->homeroom_teacher_id === $user->teacher->id;
    }

    /**
     * Cek apakah user adalah wali kelas
     */
    protected function isHomeroomTeacher(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $u->isHomeroom() || (bool) $u->teacher?->homeroomClass;
    }

    /**
     * Cek apakah user adalah guru BK / Konselor
     */
    protected function isCounselorTeacher(?User $user = null): bool
    {
        $u = $user ?? Auth::user();

        return $u ? $u->isCounselor() : false;
    }

    /**
     * Cek apakah user adalah siswa atau orang tua
     */
    protected function isStudentOrParent(?User $user = null): bool
    {
        $u = $user ?? Auth::user();

        return $u && ($u->isStudent() || $u->isParent());
    }

    /**
     * 1. Dashboard Rapor Kurnas
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        // Jika siswa atau orang tua, arahkan langsung ke Rapor Saya
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $academicYear = $setting->academicYear ?? AcademicYear::where('is_active', true)->first();
        $canManage = $this->isCurriculumAdmin($user);
        $isHomeroom = $this->isHomeroomTeacher($user);
        $isCounselor = $this->isCounselorTeacher($user);

        // Statistik umum (berbasis Master Data SIS-SMA1LE)
        $schoolIdentity = SchoolIdentity::current();
        $totalTeachers = Teacher::where('is_active', true)->count();
        $totalClasses = SchoolClass::count();
        $totalStudents = Student::where('is_active', true)->count();
        $totalSubjects = Subject::count();
        $totalCourseClasses = CourseClass::count();
        $totalExtracurriculars = Extracurricular::where('is_active', true)->count();
        $totalSubjectGroups = KurnasSubjectGroup::count();
        $totalCocurricularProjects = KurnasCocurricularProject::where('academic_year_id', $setting->academic_year_id)
            ->where('semester', $setting->semester)
            ->count();

        // Hitung progres pengisian nilai
        $scoredCoursesCount = KurnasCourseScore::where('academic_year_id', $setting->academic_year_id)
            ->where('semester', $setting->semester)
            ->distinct('course_class_id')
            ->count('course_class_id');

        $scoredPercentage = $totalCourseClasses > 0 ? round(($scoredCoursesCount / $totalCourseClasses) * 100, 1) : 0;

        // Progres wali kelas
        $completedHomeroomsCount = KurnasHomeroomRecord::where('academic_year_id', $setting->academic_year_id)
            ->where('semester', $setting->semester)
            ->distinct('school_class_id')
            ->count('school_class_id');

        $assignedHomeroomClasses = SchoolClass::whereNotNull('homeroom_teacher_id')->count();

        // Alur Status Kerja Administrator (Adaptasi 1:1 e-Rapor SMA v2025 tanpa ketergantungan Dapodik)
        $adminWorkflowSteps = [
            [
                'no' => 1,
                'title' => 'Identitas Satuan Pendidikan & Kepala Sekolah',
                'done' => ! empty($schoolIdentity->name) && ! empty($schoolIdentity->npsn) && ! empty($schoolIdentity->headmaster_name),
                'progress' => (! empty($schoolIdentity->name) && ! empty($schoolIdentity->headmaster_name)) ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'sekolah']),
            ],
            [
                'no' => 2,
                'title' => 'Data Guru & PTK Aktif (Master Data SIS-SMA1LE)',
                'done' => $totalTeachers > 0,
                'progress' => $totalTeachers > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'guru']),
            ],
            [
                'no' => 3,
                'title' => 'Data Peserta Didik & Pelengkap Siswa',
                'done' => $totalStudents > 0,
                'progress' => $totalStudents > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'siswa']),
            ],
            [
                'no' => 4,
                'title' => 'Data Kelas / Rombel & Penugasan Wali Kelas',
                'done' => $totalClasses > 0 && $assignedHomeroomClasses > 0,
                'progress' => $totalClasses > 0 ? (int) round(($assignedHomeroomClasses / $totalClasses) * 100) : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'kelas']),
            ],
            [
                'no' => 5,
                'title' => 'Data Mata Pelajaran & Pembelajaran (Guru-Mapel-Rombel)',
                'done' => $totalCourseClasses > 0,
                'progress' => $totalCourseClasses > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'pembelajaran']),
            ],
            [
                'no' => 6,
                'title' => 'Kelompok Mapel & Mapping Rapor / Mapel Gabungan',
                'done' => $totalSubjectGroups > 0,
                'progress' => $totalSubjects > 0 ? (int) min(100, round(($totalSubjectGroups / $totalSubjects) * 100)) : ($totalSubjectGroups > 0 ? 100 : 0),
                'route' => route('rapor_kurnas.settings'),
            ],
            [
                'no' => 7,
                'title' => 'Data Logo, TTD Digital & Tanggal Pembagian Rapor',
                'done' => ! empty($setting->report_date) && ! empty($setting->report_place),
                'progress' => (! empty($setting->report_date) && ! empty($setting->headmaster_name)) ? 100 : 50,
                'route' => route('rapor_kurnas.references', ['tab' => 'titimangsa']),
            ],
            [
                'no' => 8,
                'title' => 'Kegiatan & Kelompok Kokurikuler (8 Dimensi Profil Lulusan)',
                'done' => $totalCocurricularProjects > 0,
                'progress' => $totalCocurricularProjects > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.cocurricular'),
            ],
            [
                'no' => 9,
                'title' => 'Monitoring Nilai Rapor Mapel & Kelengkapan Wali Kelas',
                'done' => $scoredCoursesCount > 0 && $completedHomeroomsCount > 0,
                'progress' => (int) round(($scoredPercentage + ($totalClasses > 0 ? ($completedHomeroomsCount / $totalClasses) * 100 : 0)) / 2),
                'route' => route('rapor_kurnas.monitoring'),
            ],
            [
                'no' => 10,
                'title' => 'Cetak Rapor, Pelengkap Rapor, Leger & Buku Induk',
                'done' => $scoredCoursesCount > 0 && ! empty($setting->report_date),
                'progress' => ($scoredCoursesCount > 0 && ! empty($setting->report_date)) ? 100 : 0,
                'route' => route('rapor_kurnas.print_hub'),
            ],
        ];
        $adminWorkflowCompleted = collect($adminWorkflowSteps)->where('done', true)->count();
        $adminWorkflowPercentage = (int) round(($adminWorkflowCompleted / count($adminWorkflowSteps)) * 100);

        // Kelas yang diampu jika user adalah guru
        $myCourseClasses = [];
        $myHomeroomClass = null;
        $myScoredCount = 0;
        $myTotalCourses = 0;
        $myScoredPercentage = 0;

        if ($user && $user->teacher) {
            $myCourseClasses = CourseClass::with(['subject', 'schoolClass'])
                ->where('teacher_id', $user->teacher->id)
                ->get();

            $myTotalCourses = $myCourseClasses->count();
            if ($myTotalCourses > 0) {
                $myScoredCount = KurnasCourseScore::whereIn('course_class_id', $myCourseClasses->pluck('id'))
                    ->where('semester', $setting->semester)
                    ->distinct('course_class_id')
                    ->count('course_class_id');
                $myScoredPercentage = round(($myScoredCount / $myTotalCourses) * 100, 1);
            }

            $myHomeroomClass = SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->first();
        }

        // Role badge title
        $roleTitle = 'Pengguna Rapor';
        if ($canManage) {
            $roleTitle = $user->isSuperAdmin() ? 'Super Administrator' : ($user->isAdmin() ? 'Administrator Kurikulum' : ($user->isWakasekKurikulum() ? 'Wakasek Bidang Kurikulum' : 'Kepala Sekolah'));
        } elseif ($isHomeroom) {
            $roleTitle = 'Wali Kelas '.($myHomeroomClass ? $myHomeroomClass->name : '');
        } elseif ($isCounselor) {
            $roleTitle = 'Guru Bimbingan Konseling (BK)';
        } elseif ($user && $user->isTeacher()) {
            $roleTitle = 'Guru Mata Pelajaran';
        }

        return view('rapor_kurnas.dashboard', compact(
            'setting',
            'academicYear',
            'schoolIdentity',
            'totalTeachers',
            'totalClasses',
            'totalStudents',
            'totalSubjects',
            'totalCourseClasses',
            'totalExtracurriculars',
            'totalCocurricularProjects',
            'scoredCoursesCount',
            'scoredPercentage',
            'completedHomeroomsCount',
            'adminWorkflowSteps',
            'adminWorkflowCompleted',
            'adminWorkflowPercentage',
            'myCourseClasses',
            'myHomeroomClass',
            'myScoredCount',
            'myTotalCourses',
            'myScoredPercentage',
            'canManage',
            'isHomeroom',
            'isCounselor',
            'roleTitle'
        ));
    }

    /**
     * 2. Kelola Tujuan Pembelajaran (TP)
     */
    public function learningGoals(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);

        if (! $isCurriculum && $user && $user->teacher) {
            $mySubjectIds = CourseClass::where('teacher_id', $user->teacher->id)->pluck('subject_id')->unique();
            $subjects = Subject::whereIn('id', $mySubjectIds)->orderBy('name')->get();
            if ($subjects->isEmpty()) {
                $subjects = Subject::orderBy('name')->get();
            }
        } else {
            $subjects = Subject::orderBy('name')->get();
        }

        $selectedSubjectId = $request->query('subject_id', $subjects->first()?->id);
        $selectedFase = $request->query('fase', 'E');
        $selectedGrade = $request->query('grade', 'X');
        $selectedSemester = $request->query('semester', $setting->semester);

        $query = KurnasLearningGoal::with(['subject', 'teacher']);

        if ($selectedSubjectId) {
            $query->where('subject_id', $selectedSubjectId);
        }
        if ($selectedFase) {
            $query->where('fase', $selectedFase);
        }
        if ($selectedGrade) {
            $query->where('grade', $selectedGrade);
        }
        if ($selectedSemester) {
            $query->where('semester', $selectedSemester);
        }

        $learningGoals = $query->orderBy('code')->get();

        return view('rapor_kurnas.learning_goals.index', compact(
            'setting',
            'subjects',
            'selectedSubjectId',
            'selectedFase',
            'selectedGrade',
            'selectedSemester',
            'learningGoals',
            'isCurriculum'
        ));
    }

    public function storeLearningGoal(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pengajar dan Tim Kurikulum.');
        }

        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'fase' => 'required|in:E,F',
            'grade' => 'required|string|max:10',
            'semester' => 'required|string|max:10',
            'code' => 'required|string|max:20',
            'description' => 'required|string|min:5',
        ]);

        if (! $this->isCurriculumAdmin($user) && $user && $user->teacher) {
            $taught = CourseClass::where('teacher_id', $user->teacher->id)->where('subject_id', $validated['subject_id'])->exists();
            if (! $taught) {
                return back()->with('error', 'Anda hanya dapat menambahkan Tujuan Pembelajaran untuk mata pelajaran yang Anda ampu.');
            }
        }

        $teacherId = $user?->teacher?->id;

        // Bersihkan awalan huruf kapital atau kata berulang agar sesuai kaidah Kurnas
        $desc = ltrim($validated['description']);
        $desc = lcfirst($desc);

        KurnasLearningGoal::create([
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $teacherId,
            'fase' => $validated['fase'],
            'grade' => $validated['grade'],
            'semester' => $validated['semester'],
            'code' => strtoupper($validated['code']),
            'description' => $desc,
            'is_active' => true,
        ]);

        return back()->with('success', 'Tujuan Pembelajaran (TP) berhasil ditambahkan.');
    }

    public function updateLearningGoal(Request $request, KurnasLearningGoal $goal): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $goal->teacher_id && $goal->teacher_id !== $user?->teacher?->id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah Tujuan Pembelajaran ini.');
        }

        $validated = $request->validate([
            'code' => 'required|string|max:20',
            'description' => 'required|string|min:5',
        ]);

        $desc = lcfirst(ltrim($validated['description']));

        $goal->update([
            'code' => strtoupper($validated['code']),
            'description' => $desc,
        ]);

        return back()->with('success', 'Tujuan Pembelajaran berhasil diperbarui.');
    }

    public function destroyLearningGoal(KurnasLearningGoal $goal): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $goal->teacher_id && $goal->teacher_id !== $user?->teacher?->id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menghapus Tujuan Pembelajaran ini.');
        }

        $goal->delete();

        return back()->with('success', 'Tujuan Pembelajaran berhasil dihapus.');
    }

    /**
     * Sinkronisasi / Pembuatan Otomatis Rombel Mata Pelajaran per Kelas (KSP Kurikulum Merdeka)
     */
    public static function ensureDefaultCourseClasses(?KurnasSetting $setting = null): int
    {
        $setting = $setting ?? (new self)->getActiveSetting();
        $academicYearId = $setting->academic_year_id ?? 1;

        $schoolClasses = SchoolClass::orderBy('grade')->orderBy('name')->get();

        if (Subject::count() === 0) {
            Subject::seedPermendikdasmenSubjects();
        }

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        if ($subjects->isEmpty()) {
            $subjects = Subject::orderBy('name')->get();
        }

        $teachers = Teacher::where('is_active', true)->get();
        if ($teachers->isEmpty()) {
            $teachers = Teacher::all();
        }

        if ($schoolClasses->isEmpty() || $subjects->isEmpty() || $teachers->isEmpty()) {
            return 0;
        }

        $created = 0;

        foreach ($schoolClasses as $class) {
            foreach ($subjects as $idx => $subject) {
                // Pasangkan guru yang paling sesuai dengan mata pelajaran
                $subName = strtolower($subject->name);
                $teacher = $teachers->first(function ($t) use ($subName) {
                    $tName = strtolower($t->name ?? '');
                    $tSpec = strtolower($t->specialization ?? ($t->subject ?? ''));

                    return (! empty($tSpec) && (str_contains($subName, $tSpec) || str_contains($tSpec, $subName)))
                        || (! empty($tName) && str_contains($tName, $subName));
                }) ?: $teachers[$idx % $teachers->count()];

                $courseClass = CourseClass::firstOrCreate(
                    [
                        'subject_id' => $subject->id,
                        'class_id' => $class->id,
                        'academic_year_id' => $academicYearId,
                    ],
                    [
                        'teacher_id' => $teacher->id,
                        'kktp' => 75,
                        'is_active' => true,
                        'weight_material' => 30.0,
                        'weight_assignment' => 20.0,
                        'weight_quiz' => 30.0,
                        'weight_attendance' => 20.0,
                    ]
                );

                if ($courseClass->wasRecentlyCreated) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Endpoint Sinkronisasi Rombel Mapel per Kelas oleh Tim Kurikulum
     */
    public function syncCourseClasses(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Sinkronisasi Mapel Rapor hanya untuk Administrator dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $count = self::ensureDefaultCourseClasses($setting);

        return back()->with('success', "Sinkronisasi berhasil! {$count} rombel mata pelajaran per kelas telah dimuat otomatis dari Kurikulum Merdeka.");
    }

    /**
     * 3. Input Nilai Mata Pelajaran oleh Guru
     */
    public function scores(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);

        // Jika data rombel mata pelajaran per kelas belum ada, buat otomatis dari KSP Kurikulum Merdeka
        if (CourseClass::where('is_active', true)->count() === 0) {
            self::ensureDefaultCourseClasses($setting);
        }

        // Daftar kelas mapel
        $courseClassesQuery = CourseClass::with(['subject', 'schoolClass', 'teacher'])
            ->where('is_active', true)
            ->orderBy('class_id');

        if (! $isCurriculum && $user && $user->teacher) {
            $courseClassesQuery->where('teacher_id', $user->teacher->id);
        }

        $courseClasses = $courseClassesQuery->get();

        if ($courseClasses->isEmpty() && ! $isCurriculum) {
            return redirect()->route('rapor_kurnas.index')
                ->with('info', 'Anda belum terdaftar sebagai pengampu mata pelajaran aktif pada semester ini.');
        }

        $selectedCourseClassId = $request->query('course_class_id', $courseClasses->first()?->id);

        // Validasi akses kelas: jika bukan admin dan mencoba akses kelas yang bukan diampunya
        if (! $isCurriculum && $user && $user->teacher && $selectedCourseClassId) {
            $isMine = $courseClasses->contains('id', (int) $selectedCourseClassId);
            if (! $isMine) {
                abort(403, 'Anda tidak memiliki hak akses untuk menginput nilai pada mata pelajaran ini.');
            }
        }

        $selectedCourse = null;
        $students = collect();
        $learningGoals = collect();
        $existingScores = collect();

        if ($selectedCourseClassId) {
            $selectedCourse = CourseClass::with(['subject', 'schoolClass', 'teacher'])->find($selectedCourseClassId);

            if ($selectedCourse && $selectedCourse->schoolClass) {
                $students = Student::where('class_id', $selectedCourse->class_id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get();

                $grade = $selectedCourse->schoolClass->grade ?? 'X';
                $fase = ($grade === 'X') ? 'E' : 'F';

                $learningGoals = KurnasLearningGoal::where('subject_id', $selectedCourse->subject_id)
                    ->where('fase', $fase)
                    ->where('semester', $setting->semester)
                    ->orderBy('code')
                    ->get();

                $existingScores = KurnasCourseScore::where('course_class_id', $selectedCourse->id)
                    ->where('semester', $setting->semester)
                    ->get()
                    ->keyBy('student_id');
            }
        }

        return view('rapor_kurnas.scores.input', compact(
            'setting',
            'courseClasses',
            'selectedCourseClassId',
            'selectedCourse',
            'students',
            'learningGoals',
            'existingScores',
            'isCurriculum'
        ));
    }

    public function storeScores(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pengajar dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();

        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $validated = $request->validate([
            'course_class_id' => 'required|exists:course_classes,id',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.score' => 'nullable|numeric|min:0|max:100',
            'scores.*.mid_term_score' => 'nullable|numeric|min:0|max:100',
            'scores.*.optimal_tp' => 'nullable|array',
            'scores.*.improvement_tp' => 'nullable|array',
            'scores.*.full_description' => 'nullable|string',
        ]);

        $courseClass = CourseClass::with('subject')->findOrFail($validated['course_class_id']);

        if (! $this->isCurriculumAdmin($user) && $courseClass->teacher_id !== $user->teacher?->id) {
            abort(403, 'Anda hanya dapat menyimpan nilai pada kelas yang Anda ampu.');
        }

        DB::transaction(function () use ($validated, $setting, $courseClass) {
            foreach ($validated['scores'] as $item) {
                $studentId = $item['student_id'];
                $score = isset($item['score']) && $item['score'] !== '' ? (float) $item['score'] : null;
                $midTermScore = isset($item['mid_term_score']) && $item['mid_term_score'] !== '' ? (float) $item['mid_term_score'] : null;

                if ($score === null && $midTermScore === null) {
                    continue;
                }

                $optimalIds = $item['optimal_tp'] ?? [];
                $improvementIds = $item['improvement_tp'] ?? [];

                // Ambil deskripsi TP
                $optimalTps = KurnasLearningGoal::whereIn('id', $optimalIds)->pluck('description')->toArray();
                $improvementTps = KurnasLearningGoal::whereIn('id', $improvementIds)->pluck('description')->toArray();

                $autoOptimalDesc = ! empty($optimalTps)
                    ? 'Mencapai Kompetensi dengan sangat baik dalam hal '.implode(', ', $optimalTps).'.'
                    : null;

                $autoImprovementDesc = ! empty($improvementTps)
                    ? 'Perlu peningkatan dalam hal '.implode(', ', $improvementTps).'.'
                    : null;

                $fullDescription = trim($item['full_description'] ?? '');
                if (empty($fullDescription)) {
                    $parts = array_filter([$autoOptimalDesc, $autoImprovementDesc]);
                    $fullDescription = implode(' ', $parts);
                }

                KurnasCourseScore::updateOrCreate(
                    [
                        'course_class_id' => $courseClass->id,
                        'student_id' => $studentId,
                        'semester' => $setting->semester,
                    ],
                    [
                        'academic_year_id' => $setting->academic_year_id,
                        'score' => $score !== null ? $score : 0,
                        'mid_term_score' => $midTermScore,
                        'optimal_tp_ids' => $optimalIds,
                        'improvement_tp_ids' => $improvementIds,
                        'optimal_description' => $autoOptimalDesc,
                        'improvement_description' => $autoImprovementDesc,
                        'full_description' => $fullDescription,
                    ]
                );
            }
        });

        return back()->with('success', 'Nilai akhir rapor dan deskripsi capaian kompetensi berhasil disimpan.');
    }

    public function exportScoresTemplate(CourseClass $courseClass): StreamedResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $courseClass->teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda hanya dapat mengunduh format nilai untuk kelas yang Anda ampu.');
        }

        $setting = $this->getActiveSetting();
        $students = Student::where('class_id', $courseClass->class_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $filename = 'Format_Nilai_'.str_replace(' ', '_', $courseClass->subject->name ?? 'Mapel').'_'.str_replace(' ', '_', $courseClass->schoolClass->name ?? 'Kelas').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($students, $courseClass, $setting) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

            // Header kolom
            fputcsv($handle, ['ID_SISWA', 'NISN', 'NAMA_SISWA', 'NILAI_AKHIR', 'DESKRIPSI_CAPAIAN']);

            $existing = KurnasCourseScore::where('course_class_id', $courseClass->id)
                ->where('semester', $setting->semester)
                ->get()
                ->keyBy('student_id');

            foreach ($students as $student) {
                $scoreRow = $existing->get($student->id);
                fputcsv($handle, [
                    $student->id,
                    $student->nisn,
                    $student->name,
                    $scoreRow?->score ?? '',
                    $scoreRow?->full_description ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function importScores(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $courseClass->teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda hanya dapat mengimpor nilai untuk kelas yang Anda ampu.');
        }

        $setting = $this->getActiveSetting();

        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Input nilai rapor sedang dikunci.');
        }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $rows = array_map('str_getcsv', file($path));
        if (count($rows) <= 1) {
            return back()->with('error', 'File CSV kosong atau tidak memiliki data siswa.');
        }

        $header = array_shift($rows);
        $imported = 0;

        foreach ($rows as $row) {
            if (count($row) < 4) {
                continue;
            }

            $studentId = trim($row[0]);
            $scoreVal = trim($row[3]);
            $descVal = isset($row[4]) ? trim($row[4]) : '';

            if (is_numeric($scoreVal)) {
                $score = (float) $scoreVal;
                KurnasCourseScore::updateOrCreate(
                    [
                        'course_class_id' => $courseClass->id,
                        'student_id' => $studentId,
                        'semester' => $setting->semester,
                    ],
                    [
                        'academic_year_id' => $setting->academic_year_id,
                        'score' => $score,
                        'full_description' => $descVal,
                    ]
                );
                $imported++;
            }
        }

        return back()->with('success', "Berhasil mengimpor {$imported} data nilai siswa dari CSV.");
    }

    /**
     * 4. Nilai Ekstrakurikuler
     */
    public function extracurriculars(Request $request): View|RedirectResponse
    {
        $setting = $this->getActiveSetting();
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $isCurriculum = $this->isCurriculumAdmin($user);

        if (! $isCurriculum && $user && $user->teacher) {
            $teacherId = $user->teacher->id;
            $myExtras = Extracurricular::where('teacher_id', $teacherId)
                ->orWhereHas('teachers', function ($q) use ($teacherId) {
                    $q->where('teachers.id', $teacherId);
                })
                ->orderBy('name')
                ->get();
            $extracurriculars = $myExtras->isNotEmpty() ? $myExtras : Extracurricular::orderBy('name')->get();
        } else {
            $extracurriculars = Extracurricular::orderBy('name')->get();
        }

        $selectedExtraId = $request->query('extra_id', $extracurriculars->first()?->id);

        $selectedExtra = null;
        $students = collect();
        $existingScores = collect();

        if ($selectedExtraId) {
            $selectedExtra = Extracurricular::with('students')->find($selectedExtraId);
            if ($selectedExtra) {
                $students = $selectedExtra->students()->where('is_active', true)->orderBy('name')->get();

                $existingScores = KurnasExtracurricularScore::where('extracurricular_id', $selectedExtra->id)
                    ->where('semester', $setting->semester)
                    ->get()
                    ->keyBy('student_id');
            }
        }

        return view('rapor_kurnas.extracurriculars.index', compact(
            'setting',
            'extracurriculars',
            'selectedExtraId',
            'selectedExtra',
            'students',
            'existingScores',
            'isCurriculum'
        ));
    }

    public function storeExtracurricularScores(Request $request): RedirectResponse
    {
        $setting = $this->getActiveSetting();
        $user = Auth::user();

        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses penilaian ekstrakurikuler terbatas untuk Pembina dan Tim Kurikulum.');
        }

        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $validated = $request->validate([
            'extracurricular_id' => 'required|exists:extracurriculars,id',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.predicate' => 'required|in:Sangat Baik,Baik,Cukup,Kurang',
            'scores.*.description' => 'nullable|string',
        ]);

        if (! $this->isCurriculumAdmin($user) && ! $this->isExtracurricularCoordinator($user)) {
            abort(403, 'Anda tidak memiliki wewenang menginput nilai ekstrakurikuler.');
        }

        if (! $this->isCurriculumAdmin($user) && $user && $user->teacher) {
            $extra = Extracurricular::with('teachers')->findOrFail($validated['extracurricular_id']);
            $hasAnyAssigned = ($extra->teacher_id !== null) || $extra->teachers->isNotEmpty();
            $isPembina = ($extra->teacher_id === $user->teacher->id) || $extra->teachers->contains('id', $user->teacher->id);
            if ($hasAnyAssigned && ! $isPembina) {
                abort(403, 'Anda hanya dapat menginput nilai untuk ekstrakurikuler yang Anda bina.');
            }
        }

        foreach ($validated['scores'] as $item) {
            KurnasExtracurricularScore::updateOrCreate(
                [
                    'student_id' => $item['student_id'],
                    'extracurricular_id' => $validated['extracurricular_id'],
                    'semester' => $setting->semester,
                ],
                [
                    'academic_year_id' => $setting->academic_year_id,
                    'predicate' => $item['predicate'],
                    'description' => $item['description'] ?? 'Aktif mengikuti seluruh rangkaian kegiatan ekstrakurikuler dengan dedikasi tinggi.',
                ]
            );
        }

        return back()->with('success', 'Penilaian ekstrakurikuler berhasil disimpan.');
    }

    /**
     * 5. Kokurikuler 2025 (8 Dimensi Profil Lulusan PPA 2025 / Projek P5)
     */
    public function cocurricular(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();
        $selectedClassId = $request->query('class_id', $classes->first()?->id);
        $selectedClass = SchoolClass::find($selectedClassId);

        $grade = $selectedClass->grade ?? 'X';
        $projects = KurnasCocurricularProject::with(['coordinator', 'schoolClass'])
            ->where('grade', $grade)
            ->where('semester', $setting->semester)
            ->orderByDesc('id')
            ->get();

        $selectedProjectId = $request->query('project_id', $projects->first()?->id);
        $selectedProject = $selectedProjectId ? KurnasCocurricularProject::with(['coordinator', 'schoolClass'])->find($selectedProjectId) : null;

        $students = collect();
        $existingScores = collect();

        if ($selectedClass && $selectedProject) {
            $students = Student::where('class_id', $selectedClass->id)->where('is_active', true)->orderBy('name')->get();
            $existingScores = KurnasCocurricularScore::where('project_id', $selectedProject->id)
                ->get()
                ->keyBy('student_id');
        }

        $teachers = Teacher::where('is_active', true)->orderBy('name')->get();
        $graduateDimensions = KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025;
        $cocurricularThemes = KurnasCocurricularProject::COCURRICULAR_THEMES;
        $predicateLabels = KurnasCocurricularProject::PREDICATE_LABELS;

        return view('rapor_kurnas.cocurricular.index', compact(
            'setting',
            'isCurriculum',
            'classes',
            'selectedClassId',
            'selectedClass',
            'projects',
            'selectedProjectId',
            'selectedProject',
            'students',
            'existingScores',
            'teachers',
            'graduateDimensions',
            'cocurricularThemes',
            'predicateLabels'
        ));
    }

    public function storeCocurricularProject(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pendidik dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $validated = $request->validate([
            'grade' => 'required|in:X,XI,XII',
            'fase' => 'nullable|in:E,F',
            'group_name' => 'nullable|string|max:100',
            'school_class_id' => 'nullable|exists:school_classes,id',
            'theme' => 'required|string|max:120',
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'final_goal' => 'nullable|string',
            'target_dimensions' => 'required|array|min:1',
            'dimension_subdimensions' => 'nullable|array',
            'coordinator_teacher_id' => 'nullable|exists:teachers,id',
        ]);

        $fase = $validated['grade'] === 'X' ? 'E' : 'F';

        KurnasCocurricularProject::create([
            'academic_year_id' => $setting->academic_year_id,
            'semester' => $setting->semester,
            'grade' => $validated['grade'],
            'fase' => $fase,
            'group_name' => $validated['group_name'] ?? null,
            'school_class_id' => $validated['school_class_id'] ?? null,
            'theme' => $validated['theme'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'final_goal' => $validated['final_goal'] ?? $validated['description'],
            'target_dimensions' => array_values($validated['target_dimensions']),
            'dimension_subdimensions' => $validated['dimension_subdimensions'] ?? [],
            'coordinator_teacher_id' => $validated['coordinator_teacher_id'] ?? $user?->teacher?->id,
        ]);

        return back()->with('success', 'Tema & Kegiatan Kokurikuler berhasil ditambahkan.');
    }

    public function updateCocurricularProject(Request $request, KurnasCocurricularProject $project): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pendidik dan Tim Kurikulum.');
        }
        if (! $this->isCurriculumAdmin($user) && $project->coordinator_teacher_id && $project->coordinator_teacher_id !== $user?->teacher?->id) {
            abort(403, 'Hanya Kurikulum atau Koordinator kegiatan yang dapat mengubah kegiatan ini.');
        }

        $validated = $request->validate([
            'grade' => 'required|in:X,XI,XII',
            'fase' => 'nullable|in:E,F',
            'group_name' => 'nullable|string|max:100',
            'school_class_id' => 'nullable|exists:school_classes,id',
            'theme' => 'required|string|max:120',
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'final_goal' => 'nullable|string',
            'target_dimensions' => 'required|array|min:1',
            'dimension_subdimensions' => 'nullable|array',
            'coordinator_teacher_id' => 'nullable|exists:teachers,id',
        ]);

        $fase = $validated['grade'] === 'X' ? 'E' : 'F';

        $project->update([
            'grade' => $validated['grade'],
            'fase' => $fase,
            'group_name' => $validated['group_name'] ?? null,
            'school_class_id' => $validated['school_class_id'] ?? null,
            'theme' => $validated['theme'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'final_goal' => $validated['final_goal'] ?? $validated['description'],
            'target_dimensions' => array_values($validated['target_dimensions']),
            'dimension_subdimensions' => $validated['dimension_subdimensions'] ?? [],
            'coordinator_teacher_id' => $validated['coordinator_teacher_id'] ?? null,
        ]);

        return back()->with('success', 'Tema & Kegiatan Kokurikuler berhasil diperbarui.');
    }

    public function destroyCocurricularProject(KurnasCocurricularProject $project): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas.');
        }
        if (! $this->isCurriculumAdmin($user) && $project->coordinator_teacher_id && $project->coordinator_teacher_id !== $user?->teacher?->id) {
            abort(403, 'Hanya Tim Kurikulum atau Koordinator kegiatan yang dapat menghapus kegiatan ini.');
        }

        $project->delete();

        return back()->with('success', 'Tema & Kegiatan Kokurikuler berhasil dihapus.');
    }

    public function storeCocurricularScores(Request $request, KurnasCocurricularProject $project): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses penilaian kokurikuler terbatas untuk Pendidik dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $validated = $request->validate([
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.dimensions' => 'nullable|array',
            'scores.*.subdimensions' => 'nullable|array',
            'scores.*.process_notes' => 'nullable|string',
        ]);

        foreach ($validated['scores'] as $item) {
            KurnasCocurricularScore::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'student_id' => $item['student_id'],
                ],
                [
                    'dimension_scores' => $item['dimensions'] ?? [],
                    'subdimension_scores' => $item['subdimensions'] ?? [],
                    'process_notes' => $item['process_notes'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Penilaian Capaian Kokurikuler berhasil disimpan.');
    }

    /**
     * 6. Menu Wali Kelas (Kehadiran, Catatan Walas, Kenaikan Kelas)
     */
    public function homeroom(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $isHomeroom = $this->isHomeroomTeacher($user);

        if (! $isCurriculum && ! $isHomeroom) {
            abort(403, 'Akses menu Wali Kelas hanya untuk Wali Kelas yang ditugaskan dan Tim Kurikulum.');
        }

        if (! $isCurriculum && $user && $user->teacher) {
            $myClass = SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->first();
            if (! $myClass) {
                abort(403, 'Data kelas binaan Anda tidak ditemukan.');
            }
            $classes = collect([$myClass]);
            $selectedClassId = $myClass->id;
            $selectedClass = $myClass;
        } else {
            $classes = SchoolClass::orderBy('name')->get();
            $myClassId = $user?->teacher?->homeroomClass?->id;
            $selectedClassId = $request->query('class_id', $myClassId ?? $classes->first()?->id);
            $selectedClass = SchoolClass::with('homeroomTeacher')->find($selectedClassId);
        }

        $students = collect();
        $existingRecords = collect();

        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $existingRecords = KurnasHomeroomRecord::where('school_class_id', $selectedClass->id)
                ->where('semester', $setting->semester)
                ->get()
                ->keyBy('student_id');
        }

        return view('rapor_kurnas.homeroom.index', compact(
            'setting',
            'classes',
            'selectedClassId',
            'selectedClass',
            'students',
            'existingRecords',
            'isCurriculum'
        ));
    }

    /**
     * Tarik otomatis rekap kehadiran dari modul Presensi SIS-SMA1LE
     */
    public function syncHomeroomAttendance(SchoolClass $schoolClass): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $schoolClass->homeroom_teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda hanya dapat menarik data kehadiran untuk kelas binaan Anda.');
        }

        $setting = $this->getActiveSetting();
        $academicYear = $setting->academicYear ?? AcademicYear::find($setting->academic_year_id);
        $students = Student::where('class_id', $schoolClass->id)->where('is_active', true)->get();

        // Tentukan rentang tanggal semester aktif agar rekap tidak tercampur lintas semester
        $dateFrom = $academicYear?->start_date?->toDateString();
        $dateTo = $academicYear?->end_date?->toDateString();
        if (! $dateFrom || ! $dateTo) {
            if ($academicYear && preg_match('/(\d{4})\/(\d{4})/', (string) $academicYear->name, $m)) {
                if ((string) $setting->semester === '2') {
                    $dateFrom = "{$m[2]}-01-01";
                    $dateTo = "{$m[2]}-06-30";
                } else {
                    $dateFrom = "{$m[1]}-07-01";
                    $dateTo = "{$m[1]}-12-31";
                }
            }
        }

        $synced = 0;
        foreach ($students as $student) {
            $baseQuery = Attendance::where('student_id', $student->id);
            if ($dateFrom && $dateTo) {
                $baseQuery->whereBetween('date', [$dateFrom, $dateTo]);
            }

            $sickCount = (clone $baseQuery)->whereIn('status', ['SAKIT', 'sakit', 'Sakit'])->count();
            $permissionCount = (clone $baseQuery)->whereIn('status', ['IZIN', 'izin', 'Izin'])->count();
            $absentCount = (clone $baseQuery)->whereIn('status', ['ALPA', 'alpa', 'Alpa'])->count();

            KurnasHomeroomRecord::updateOrCreate(
                [
                    'school_class_id' => $schoolClass->id,
                    'student_id' => $student->id,
                    'semester' => $setting->semester,
                ],
                [
                    'academic_year_id' => $setting->academic_year_id,
                    'sick' => $sickCount,
                    'permission' => $permissionCount,
                    'absent' => $absentCount,
                ]
            );
            $synced++;
        }

        return back()->with('success', "Berhasil menarik otomatis data presensi riil untuk {$synced} siswa.");
    }

    public function storeHomeroom(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $schoolClass->homeroom_teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda hanya dapat menyimpan catatan wali kelas untuk kelas binaan Anda.');
        }

        $setting = $this->getActiveSetting();
        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $validated = $request->validate([
            'records' => 'required|array',
            'records.*.student_id' => 'required|exists:students,id',
            'records.*.sick' => 'nullable|integer|min:0',
            'records.*.permission' => 'nullable|integer|min:0',
            'records.*.absent' => 'nullable|integer|min:0',
            'records.*.note' => 'nullable|string',
            'records.*.attitude_description' => 'nullable|string',
            'records.*.parent_response' => 'nullable|string',
            'records.*.status_promotion' => 'nullable|string',
            'records.*.promotion_target_grade' => 'nullable|string',
        ]);

        foreach ($validated['records'] as $item) {
            KurnasHomeroomRecord::updateOrCreate(
                [
                    'school_class_id' => $schoolClass->id,
                    'student_id' => $item['student_id'],
                    'semester' => $setting->semester,
                ],
                [
                    'academic_year_id' => $setting->academic_year_id,
                    'sick' => (int) ($item['sick'] ?? 0),
                    'permission' => (int) ($item['permission'] ?? 0),
                    'absent' => (int) ($item['absent'] ?? 0),
                    'note' => $item['note'] ?? null,
                    'attitude_description' => $item['attitude_description'] ?? null,
                    'parent_response' => $item['parent_response'] ?? null,
                    'status_promotion' => $item['status_promotion'] ?? null,
                    'promotion_target_grade' => $item['promotion_target_grade'] ?? null,
                ]
            );
        }

        return back()->with('success', 'Data kelengkapan rapor kelas berhasil disimpan.');
    }

    /**
     * 7. Pusat Cetak Rapor (Print Hub)
     */
    public function printHub(Request $request): View|RedirectResponse
    {
        $setting = $this->getActiveSetting();
        $user = Auth::user();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $isHomeroom = $this->isHomeroomTeacher($user);

        if (! $isCurriculum && ! $isHomeroom) {
            abort(403, 'Akses menu Cetak Rapor hanya untuk Wali Kelas dan Tim Manajemen Kurikulum.');
        }

        if (! $isCurriculum && $isHomeroom && $user && $user->teacher) {
            $myClass = SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->first();
            $classes = $myClass ? collect([$myClass]) : SchoolClass::orderBy('name')->get();
            $selectedClassId = $myClass?->id ?? $request->query('class_id');
            $selectedClass = $myClass ?? SchoolClass::with('homeroomTeacher')->find($selectedClassId);
        } else {
            $classes = SchoolClass::orderBy('name')->get();
            $selectedClassId = $request->query('class_id', $classes->first()?->id);
            $selectedClass = SchoolClass::with('homeroomTeacher')->find($selectedClassId);
        }

        $students = collect();
        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)->where('is_active', true)->orderBy('name')->get();
        }

        return view('rapor_kurnas.print.index', compact(
            'setting',
            'classes',
            'selectedClassId',
            'selectedClass',
            'students',
            'isCurriculum'
        ));
    }

    /**
     * Cetak Sampul / Cover Rapor
     */
    public function printCover(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak sampul rapor peserta didik ini.');
        }

        $setting = $this->getActiveSetting();
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        return view('rapor_kurnas.print.cover', compact('setting', 'student', 'school', 'identity'));
    }

    /**
     * Cetak Identitas Peserta Didik
     */
    public function printIdentity(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak identitas peserta didik ini.');
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'parents']);
        $setting = $this->getActiveSetting();
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        return view('rapor_kurnas.print.identity', compact('setting', 'student', 'school', 'identity'));
    }

    /**
     * Cetak Lembar Nilai Akademik (Standar Kemendikbudristek e-Rapor SMA 2025)
     * WAJIB: Tanda tangan Kepala Sekolah di KIRI, Wali Kelas di KANAN!
     */
    public function printAcademic(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak rapor akademik peserta didik ini.');
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'parents']);
        $setting = $this->getActiveSetting();
        $schoolClass = $student->schoolClass;
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        // Ambil nilai per mapel
        $subjectGroups = KurnasSubjectGroup::with('subject')
            ->where('is_active', true)
            ->orderBy('group_type')
            ->orderBy('order_number')
            ->get();
        if ($subjectGroups->isEmpty()) {
            $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }

        // Cari course scores siswa ini
        $scores = KurnasCourseScore::with(['courseClass.subject'])
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->get();

        // Mapel Gabungan untuk Kelas X (Fase E)
        $combinedSubjects = collect();
        if ($setting->combine_science_social && ($schoolClass->grade ?? 'X') === 'X') {
            $combinedSubjects = KurnasSubjectCombine::where('grade', 'X')->where('is_active', true)->get();
        }

        // Nilai Ekstrakurikuler
        $extracurriculars = KurnasExtracurricularScore::with('extracurricular')
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->get();

        // Kehadiran & Catatan Walas
        $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->first();

        return view('rapor_kurnas.print.academic', compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity',
            'subjectGroups',
            'scores',
            'combinedSubjects',
            'extracurriculars',
            'homeroom'
        ));
    }

    /**
     * Cetak Rapor Kokurikuler (PPA 2025 / P5)
     */
    public function printCocurricular(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak rapor kokurikuler peserta didik ini.');
        }

        $student->loadMissing(['schoolClass.homeroomTeacher']);
        $setting = $this->getActiveSetting();
        $schoolClass = $student->schoolClass;
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        $grade = $schoolClass->grade ?? 'X';
        $projects = KurnasCocurricularProject::where('grade', $grade)
            ->where('semester', $setting->semester)
            ->where(function ($q) use ($schoolClass) {
                $q->whereNull('school_class_id');
                if ($schoolClass) {
                    $q->orWhere('school_class_id', $schoolClass->id);
                }
            })
            ->get();

        $scores = KurnasCocurricularScore::where('student_id', $student->id)
            ->get()
            ->keyBy('project_id');

        return view('rapor_kurnas.print.cocurricular', compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity',
            'projects',
            'scores'
        ));
    }

    /**
     * Cetak Rapor Lengkap 1 Paket (Cover + Identitas + Akademik + Kokurikuler)
     */
    public function printFull(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak rapor lengkap peserta didik ini.');
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'parents']);
        $setting = $this->getActiveSetting();
        $schoolClass = $student->schoolClass;
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        $subjectGroups = KurnasSubjectGroup::with('subject')
            ->where('is_active', true)
            ->orderBy('group_type')
            ->orderBy('order_number')
            ->get();
        if ($subjectGroups->isEmpty()) {
            $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }
        $scores = KurnasCourseScore::with(['courseClass.subject'])
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->get();

        $combinedSubjects = collect();
        if ($setting->combine_science_social && ($schoolClass->grade ?? 'X') === 'X') {
            $combinedSubjects = KurnasSubjectCombine::where('grade', 'X')->where('is_active', true)->get();
        }

        $extracurriculars = KurnasExtracurricularScore::with('extracurricular')
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->get();

        $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->first();

        $grade = $schoolClass->grade ?? 'X';
        $projects = KurnasCocurricularProject::where('grade', $grade)
            ->where('semester', $setting->semester)
            ->where(function ($q) use ($schoolClass) {
                $q->whereNull('school_class_id');
                if ($schoolClass) {
                    $q->orWhere('school_class_id', $schoolClass->id);
                }
            })
            ->get();

        $cocurricularScores = KurnasCocurricularScore::where('student_id', $student->id)
            ->get()
            ->keyBy('project_id');

        return view('rapor_kurnas.print.full', compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity',
            'subjectGroups',
            'scores',
            'combinedSubjects',
            'extracurriculars',
            'homeroom',
            'projects',
            'cocurricularScores'
        ));
    }

    /**
     * Cetak Leger Nilai Kelas
     */
    public function printLeger(SchoolClass $schoolClass): View
    {
        if (! $this->canAccessClassReport(Auth::user(), $schoolClass)) {
            abort(403, 'Anda tidak memiliki akses ke leger kelas ini.');
        }

        $schoolClass->loadMissing('homeroomTeacher');
        $setting = $this->getActiveSetting();
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        $students = Student::where('class_id', $schoolClass->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $courseClasses = CourseClass::with('subject')
            ->where('class_id', $schoolClass->id)
            ->get();

        $shortNames = KurnasSubjectGroup::whereNotNull('short_name')
            ->pluck('short_name', 'subject_id');

        $scores = KurnasCourseScore::whereIn('course_class_id', $courseClasses->pluck('id'))
            ->where('semester', $setting->semester)
            ->get()
            ->groupBy('student_id');

        $homerooms = KurnasHomeroomRecord::where('school_class_id', $schoolClass->id)
            ->where('semester', $setting->semester)
            ->get()
            ->keyBy('student_id');

        return view('rapor_kurnas.print.leger', compact(
            'setting',
            'schoolClass',
            'school',
            'identity',
            'students',
            'courseClasses',
            'shortNames',
            'scores',
            'homerooms'
        ));
    }

    /**
     * Export Leger Nilai Kelas ke CSV (kompatibel Excel, format e-Rapor SMA)
     */
    public function exportLegerCsv(SchoolClass $schoolClass): StreamedResponse
    {
        if (! $this->canAccessClassReport(Auth::user(), $schoolClass)) {
            abort(403, 'Anda tidak memiliki akses untuk mengekspor leger kelas ini.');
        }

        $setting = $this->getActiveSetting();
        $students = Student::where('class_id', $schoolClass->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $courseClasses = CourseClass::with('subject')
            ->where('class_id', $schoolClass->id)
            ->get();

        $shortNames = KurnasSubjectGroup::pluck('short_name', 'subject_id');

        $scoresByStudent = KurnasCourseScore::whereIn('course_class_id', $courseClasses->pluck('id'))
            ->where('semester', $setting->semester)
            ->get()
            ->groupBy('student_id');

        $homerooms = KurnasHomeroomRecord::where('school_class_id', $schoolClass->id)
            ->where('semester', $setting->semester)
            ->get()
            ->keyBy('student_id');

        // Hitung rata-rata dan peringkat siswa
        $averages = [];
        foreach ($students as $st) {
            $stScores = $scoresByStudent->get($st->id, collect())->keyBy('course_class_id');
            $total = 0.0;
            $count = 0;
            foreach ($courseClasses as $cc) {
                $val = $stScores->get($cc->id)?->score;
                if ($val !== null) {
                    $total += (float) $val;
                    $count++;
                }
            }
            $averages[$st->id] = $count > 0 ? round($total / $count, 2) : 0.0;
        }
        $sortedAverages = $averages;
        arsort($sortedAverages);
        $ranks = [];
        $rankCounter = 1;
        foreach (array_keys($sortedAverages) as $sid) {
            $ranks[$sid] = $averages[$sid] > 0 ? $rankCounter++ : '-';
        }

        $filename = 'leger_'.Str::slug($schoolClass->name).'_sem'.$setting->semester.'_'.date('Ymd').'.csv';

        return response()->stream(function () use ($students, $courseClasses, $shortNames, $scoresByStudent, $homerooms, $ranks) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            $headers = ['NO', 'NIS', 'NISN', 'NAMA SISWA'];
            foreach ($courseClasses as $cc) {
                $short = $shortNames->get($cc->subject_id);
                $headers[] = $short ?: ($cc->subject->code ?: $cc->subject->name);
            }
            $headers = array_merge($headers, ['JUMLAH', 'RATA-RATA', 'RANK', 'S', 'I', 'A', 'STATUS']);
            fputcsv($handle, $headers);

            foreach ($students as $index => $st) {
                $stScores = $scoresByStudent->get($st->id, collect())->keyBy('course_class_id');
                $hr = $homerooms->get($st->id);
                $total = 0.0;
                $count = 0;
                $row = [$index + 1, $st->nis ?? '-', $st->nisn ?? '-', $st->name];

                foreach ($courseClasses as $cc) {
                    $val = $stScores->get($cc->id)?->score;
                    if ($val !== null) {
                        $total += (float) $val;
                        $count++;
                        $row[] = round((float) $val);
                    } else {
                        $row[] = '-';
                    }
                }

                $avg = $count > 0 ? number_format($total / $count, 2, '.', '') : '0.00';
                $row[] = $count > 0 ? round($total) : 0;
                $row[] = $avg;
                $row[] = $ranks[$st->id] ?? '-';
                $row[] = $hr?->sick ?? 0;
                $row[] = $hr?->permission ?? 0;
                $row[] = $hr?->absent ?? 0;
                $row[] = $hr?->status_promotion ?? '-';

                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Cetak Surat Keterangan Lulus (SKL) Resmi e-Rapor SMA
     */
    public function printSkl(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak SKL peserta didik ini.');
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'parents']);
        $setting = $this->getActiveSetting();
        $identity = SchoolIdentity::current();
        $school = SchoolSetting::pluck('value', 'key');
        $transcript = KurnasTranscript::firstOrCreate(
            ['student_id' => $student->id],
            ['status_graduation' => 'LULUS']
        );

        $subjectGroups = KurnasSubjectGroup::with('subject')
            ->where('is_active', true)
            ->where('is_transcript', true)
            ->orderBy('group_type')
            ->orderBy('order_number')
            ->get();
        if ($subjectGroups->isEmpty()) {
            $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }

        $scoresBySubject = [];
        $courseScores = KurnasCourseScore::with('courseClass.subject')
            ->where('student_id', $student->id)
            ->get();

        foreach ($subjectGroups as $group) {
            $subId = $group->subject_id;
            $matches = $courseScores->filter(fn ($cs) => ($cs->courseClass->subject_id ?? 0) === $subId && $cs->score !== null);
            $avgScore = $matches->isNotEmpty() ? round((float) $matches->avg('score'), 2) : ($transcript->subject_final_scores[$subId]['average'] ?? null);
            $examScore = $transcript->school_exam_scores[$subId] ?? null;

            $finalScore = $avgScore;
            if ($avgScore !== null && $examScore !== null) {
                $finalScore = round(($avgScore * 0.6) + ($examScore * 0.4), 2);
            }

            $scoresBySubject[$subId] = [
                'report_average' => $avgScore,
                'exam_score' => $examScore,
                'final_score' => $finalScore,
            ];
        }

        return view('rapor_kurnas.print.skl', compact(
            'setting',
            'student',
            'transcript',
            'school',
            'identity',
            'subjectGroups',
            'scoresBySubject'
        ));
    }

    /**
     * 8. Transkrip & Buku Induk
     */
    public function transcripts(Request $request): View
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pengajar dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $isCounselor = $this->isCounselorTeacher($user);
        $isHomeroom = $this->isHomeroomTeacher($user);

        if (! $isCurriculum && ! $isCounselor && $isHomeroom && $user && $user->teacher) {
            $myClass = SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->first();
            $classes = $myClass ? collect([$myClass]) : SchoolClass::orderBy('name')->get();
            $selectedClassId = $myClass?->id ?? $request->query('class_id');
            $selectedClass = $myClass ?? SchoolClass::find($selectedClassId);
        } else {
            $classes = SchoolClass::orderBy('name')->get();
            $selectedClassId = $request->query('class_id', $classes->first()?->id);
            $selectedClass = SchoolClass::find($selectedClassId);
        }

        $students = collect();
        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)->where('is_active', true)->orderBy('name')->get();
        }

        return view('rapor_kurnas.transcripts.index', compact('setting', 'classes', 'selectedClassId', 'selectedClass', 'students', 'isCurriculum'));
    }

    /**
     * 9. Pengaturan & Referensi (Admin / Kurikulum)
     */
    public function settings(): View
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Rapor Kurnas hanya untuk Administrator dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $academicYears = AcademicYear::orderByDesc('id')->get();
        $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();

        return view('rapor_kurnas.settings.index', compact('setting', 'academicYears', 'subjectGroups'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Rapor Kurnas hanya untuk Administrator dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $isPartialTitimangsa = $request->boolean('_partial_titimangsa') || ! $request->has('academic_year_id');

        $validated = $request->validate([
            'academic_year_id' => $isPartialTitimangsa ? 'nullable|exists:academic_years,id' : 'required|exists:academic_years,id',
            'semester' => $isPartialTitimangsa ? 'nullable|in:1,2' : 'required|in:1,2',
            'report_date' => 'required|date',
            'mid_term_report_date' => 'nullable|date',
            'report_place' => 'required|string|max:100',
            'headmaster_name' => $isPartialTitimangsa ? 'nullable|string|max:150' : 'required|string|max:150',
            'headmaster_nip' => 'nullable|string|max:50',
            'headmaster_label' => 'nullable|string|max:100',
            'nip_label' => 'nullable|string|max:100',
            'headmaster_signature_position' => 'nullable|in:left_parallel,bottom_center',
            'print_paper_size' => 'nullable|in:A4,F4',
            'print_margin_top' => 'nullable|integer|min:5|max:50',
            'print_margin_right' => 'nullable|integer|min:5|max:50',
            'print_margin_bottom' => 'nullable|integer|min:5|max:50',
            'print_margin_left' => 'nullable|integer|min:5|max:50',
            'print_first_page' => 'nullable|integer|min:1|max:20',
            'cocurricular_mode' => 'nullable|in:kokurikuler_2025,p5_legacy',
            'skl_number_prefix' => 'nullable|string|max:100',
            'skl_opening_text' => 'nullable|string|max:2000',
            'skl_closing_text' => 'nullable|string|max:2000',
            'headmaster_signature' => 'nullable|image|max:2048',
            'school_stamp' => 'nullable|image|max:2048',
            'is_locked' => 'nullable|boolean',
            'combine_science_social' => 'nullable|boolean',
            'is_published_to_students' => 'nullable|boolean',
            'show_signature_image' => 'nullable|boolean',
            'show_homeroom_name' => 'nullable|boolean',
        ]);

        if ($isPartialTitimangsa) {
            $setting->update([
                'report_place' => $validated['report_place'],
                'report_date' => $validated['report_date'],
                'mid_term_report_date' => $validated['mid_term_report_date'] ?? $setting->mid_term_report_date,
            ]);

            return back()->with('success', 'Titimangsa & tanggal rapor berhasil diperbarui.');
        }

        $data = [
            'academic_year_id' => $validated['academic_year_id'],
            'semester' => $validated['semester'],
            'report_date' => $validated['report_date'],
            'mid_term_report_date' => $validated['mid_term_report_date'] ?? $setting->mid_term_report_date,
            'report_place' => $validated['report_place'],
            'headmaster_name' => $validated['headmaster_name'],
            'headmaster_nip' => $validated['headmaster_nip'] ?? null,
            'headmaster_label' => $validated['headmaster_label'] ?? $setting->headmaster_label,
            'nip_label' => $validated['nip_label'] ?? $setting->nip_label,
            'headmaster_signature_position' => $validated['headmaster_signature_position'] ?? $setting->headmaster_signature_position,
            'print_paper_size' => $validated['print_paper_size'] ?? $setting->print_paper_size,
            'print_margin_top' => $validated['print_margin_top'] ?? $setting->print_margin_top,
            'print_margin_right' => $validated['print_margin_right'] ?? $setting->print_margin_right,
            'print_margin_bottom' => $validated['print_margin_bottom'] ?? $setting->print_margin_bottom,
            'print_margin_left' => $validated['print_margin_left'] ?? $setting->print_margin_left,
            'print_first_page' => $validated['print_first_page'] ?? $setting->print_first_page,
            'cocurricular_mode' => $validated['cocurricular_mode'] ?? $setting->cocurricular_mode,
            'skl_number_prefix' => $validated['skl_number_prefix'] ?? $setting->skl_number_prefix,
            'skl_opening_text' => $validated['skl_opening_text'] ?? $setting->skl_opening_text,
            'skl_closing_text' => $validated['skl_closing_text'] ?? $setting->skl_closing_text,
            'is_locked' => $request->has('is_locked'),
            'combine_science_social' => $request->has('combine_science_social'),
            'is_published_to_students' => $request->has('is_published_to_students'),
            'show_signature_image' => $request->has('show_signature_image'),
            'show_homeroom_name' => $request->has('show_homeroom_name') ? $request->boolean('show_homeroom_name') : $setting->show_homeroom_name,
        ];

        if ($request->hasFile('headmaster_signature')) {
            $file = $request->file('headmaster_signature');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'ttd_kepsek_'.time().'.'.$ext;
            $path = $file->storeAs('kurnas', $filename, 'public');
            try {
                @copy(Storage::disk('public')->path($path), public_path('storage/'.$path));
            } catch (\Throwable $e) {
            }
            $data['headmaster_signature'] = $path;
        }

        if ($request->hasFile('school_stamp')) {
            $file = $request->file('school_stamp');
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $filename = 'stempel_sekolah_'.time().'.'.$ext;
            $path = $file->storeAs('kurnas', $filename, 'public');
            try {
                @copy(Storage::disk('public')->path($path), public_path('storage/'.$path));
            } catch (\Throwable $e) {
            }
            $data['school_stamp'] = $path;
        }

        $setting->update($data);

        return back()->with('success', 'Pengaturan Rapor Kurnas berhasil diperbarui.');
    }

    public function toggleLock(): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Penguncian Periode Rapor hanya untuk Administrator dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $setting->update(['is_locked' => ! $setting->is_locked]);

        $status = $setting->is_locked ? 'DITUTUP / DIKUNCI' : 'DIBUKA';

        return back()->with('success', "Status input nilai rapor berhasil diubah menjadi {$status}.");
    }

    public function updateSubjectGroups(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Struktur Mapel hanya untuk Administrator dan Tim Kurikulum.');
        }

        $validated = $request->validate([
            'mappings' => 'required|array',
            'mappings.*.id' => 'required|exists:kurnas_subject_groups,id',
            'mappings.*.group_type' => 'required|in:A,B,C',
            'mappings.*.order_number' => 'required|integer',
            'mappings.*.display_name' => 'nullable|string|max:150',
            'mappings.*.short_name' => 'nullable|string|max:50',
            'mappings.*.is_transcript' => 'nullable|boolean',
            'mappings.*.is_active' => 'nullable|boolean',
        ]);

        foreach ($validated['mappings'] as $item) {
            $group = KurnasSubjectGroup::find($item['id']);
            if (! $group) {
                continue;
            }
            $updateData = [
                'group_type' => $item['group_type'],
                'order_number' => $item['order_number'],
                'display_name' => $item['display_name'] ?? $group->display_name,
            ];
            if (array_key_exists('short_name', $item)) {
                $updateData['short_name'] = $item['short_name'] ?: null;
            }
            if (array_key_exists('is_transcript', $item)) {
                $updateData['is_transcript'] = (bool) $item['is_transcript'];
            }
            if (array_key_exists('is_active', $item)) {
                $updateData['is_active'] = (bool) $item['is_active'];
            }
            $group->update($updateData);
        }

        return back()->with('success', 'Struktur dan urutan kelompok mata pelajaran rapor berhasil disimpan.');
    }

    /**
     * 10. Status Penilaian & Audit Monitoring (Standar e-Rapor SMA 2025 Hal 76-78)
     */
    public function statusMonitoring(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $selectedGrade = $request->query('grade', 'all');
        $academicYearId = $request->query('academic_year_id', $setting->academic_year_id);
        $semester = $request->query('semester', $setting->semester);

        $classesQuery = SchoolClass::with(['homeroomTeacher'])->orderBy('name');
        if ($selectedGrade !== 'all') {
            $classesQuery->where('grade', $selectedGrade);
        }
        $classes = $classesQuery->get();
        $classIds = $classes->pluck('id');

        // Ambil Course Classes
        $courseClasses = CourseClass::with(['subject', 'teacher', 'schoolClass'])
            ->whereIn('class_id', $classIds)
            ->where('is_active', true)
            ->orderBy('class_id')
            ->get();

        $monitoringData = [];
        $totalCourseClasses = count($courseClasses);
        $completedCourses = 0;

        foreach ($courseClasses as $course) {
            $studentCount = Student::where('class_id', $course->class_id)->where('is_active', true)->count();
            $courseScores = KurnasCourseScore::where('course_class_id', $course->id)
                ->where('academic_year_id', $academicYearId)
                ->where('semester', $semester)
                ->whereNotNull('score')
                ->get();
            $scoredCount = $courseScores->count();
            $descCount = $courseScores->filter(fn ($s) => trim((string) $s->full_description) !== '')->count();

            $percentage = $studentCount > 0 ? (int) round(($scoredCount / $studentCount) * 100) : 0;
            if ($percentage >= 100 && $studentCount > 0) {
                $completedCourses++;
            }

            $tpCount = KurnasLearningGoal::where('subject_id', $course->subject_id)
                ->where('grade', $course->schoolClass->grade ?? 'X')
                ->where('semester', $semester)
                ->count();

            $monitoringData[] = [
                'course' => $course,
                'total_students' => $studentCount,
                'scored_count' => $scoredCount,
                'desc_count' => $descCount,
                'max_score' => $courseScores->max('score'),
                'min_score' => $courseScores->min('score'),
                'avg_score' => $courseScores->isNotEmpty() ? round((float) $courseScores->avg('score'), 1) : null,
                'percentage' => $percentage,
                'tp_count' => $tpCount,
                'is_completed' => $percentage >= 100 && $studentCount > 0,
            ];
        }

        // Monitoring Wali Kelas
        $homeroomMonitoring = [];
        $completedHomerooms = 0;
        foreach ($classes as $cl) {
            $studentCount = Student::where('class_id', $cl->id)->where('is_active', true)->count();
            $records = KurnasHomeroomRecord::where('school_class_id', $cl->id)
                ->where('academic_year_id', $academicYearId)
                ->where('semester', $semester)
                ->get();

            $filledNotesCount = $records->whereNotNull('note')->count();
            $hasAttendance = $records->where('sick', '>', 0)->count() + $records->where('permission', '>', 0)->count() + $records->where('absent', '>', 0)->count();
            $decidedPromotionCount = $records->whereNotNull('status_promotion')->count();

            $percentage = $studentCount > 0 ? (int) round(($filledNotesCount / $studentCount) * 100) : 0;
            if ($percentage >= 100 && $studentCount > 0) {
                $completedHomerooms++;
            }

            $homeroomMonitoring[] = [
                'class' => $cl,
                'total_students' => $studentCount,
                'filled_notes' => $filledNotesCount,
                'has_attendance' => $hasAttendance > 0,
                'decided_promotion' => $decidedPromotionCount,
                'percentage' => $percentage,
                'is_completed' => $percentage >= 100 && $studentCount > 0,
            ];
        }

        // Monitoring Kokurikuler P5
        $projects = KurnasCocurricularProject::where('academic_year_id', $academicYearId)
            ->where('semester', $semester)
            ->with('coordinator')
            ->get();

        $projectMonitoring = [];
        foreach ($projects as $proj) {
            $totalTargetStudents = Student::whereHas('schoolClass', function ($q) use ($proj) {
                $q->where('grade', $proj->grade);
            })->where('is_active', true)->count();

            $scoredStudents = KurnasCocurricularScore::where('project_id', $proj->id)
                ->distinct('student_id')
                ->count('student_id');

            $projectMonitoring[] = [
                'project' => $proj,
                'total_students' => $totalTargetStudents,
                'scored_students' => $scoredStudents,
                'percentage' => $totalTargetStudents > 0 ? (int) round(($scoredStudents / $totalTargetStudents) * 100) : 0,
            ];
        }

        $overallProgress = $totalCourseClasses > 0 ? (int) round(($completedCourses / $totalCourseClasses) * 100) : 0;

        return view('rapor_kurnas.monitoring.index', compact(
            'setting',
            'classes',
            'selectedGrade',
            'monitoringData',
            'homeroomMonitoring',
            'projectMonitoring',
            'totalCourseClasses',
            'completedCourses',
            'completedHomerooms',
            'overallProgress'
        ));
    }

    /**
     * 11. Perkembangan Nilai Siswa Multi-Semester & SNBP Tracker (e-Rapor 2025 Hal 79-82)
     */
    public function growthTracker(Request $request): View
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pengajar dan Bimbingan Konseling.');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $isCounselor = $this->isCounselorTeacher($user);
        $isHomeroom = $this->isHomeroomTeacher($user);

        if (! $isCurriculum && ! $isCounselor && $isHomeroom && $user && $user->teacher) {
            $myClass = SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->first();
            $classes = $myClass ? collect([$myClass]) : SchoolClass::orderBy('name')->get();
            $selectedClassId = $myClass?->id ?? $request->query('class_id');
            $selectedClass = $myClass ?? SchoolClass::find($selectedClassId);
        } else {
            $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();
            $selectedClassId = $request->query('class_id', $classes->first()?->id);
            $selectedClass = SchoolClass::find($selectedClassId);
        }

        $students = collect();
        if ($selectedClass) {
            $students = Student::where('class_id', $selectedClass->id)->where('is_active', true)->orderBy('name')->get();
        }

        $selectedStudentId = $request->query('student_id', $students->first()?->id);
        $selectedStudent = $selectedStudentId ? Student::with(['schoolClass'])->find($selectedStudentId) : null;

        $studentGrowthData = [];
        $semesterAverages = [];
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        if ($selectedStudent) {
            $allScores = KurnasCourseScore::with(['courseClass.subject', 'academicYear'])
                ->where('student_id', $selectedStudent->id)
                ->get();

            $transcript = KurnasTranscript::firstOrCreate(
                ['student_id' => $selectedStudent->id],
                [
                    'status_graduation' => 'BELUM LULUS',
                    'is_eligible_snbp' => false,
                ]
            );

            for ($sem = 1; $sem <= 6; $sem++) {
                $semScores = $allScores->filter(function ($item) use ($sem) {
                    return (int) $item->semester === $sem;
                });

                if ($semScores->isNotEmpty()) {
                    $avg = round($semScores->avg('score'), 2);
                    $semesterAverages[$sem] = $avg;
                } else {
                    $savedSem = $transcript->semester_1_6_scores[$sem] ?? null;
                    if ($savedSem && isset($savedSem['average'])) {
                        $semesterAverages[$sem] = (float) $savedSem['average'];
                    } else {
                        $semesterAverages[$sem] = null;
                    }
                }
            }

            foreach ($subjects as $sub) {
                $subScores = [];
                $subDescriptions = [];
                for ($sem = 1; $sem <= 6; $sem++) {
                    $sc = $allScores->first(function ($item) use ($sub, $sem) {
                        return ($item->courseClass->subject_id ?? 0) === $sub->id && (int) $item->semester === $sem;
                    });
                    $val = $sc ? (float) $sc->score : ($transcript->subject_final_scores[$sub->id]['semesters'][$sem] ?? null);
                    $subScores[$sem] = $val;
                    $subDescriptions[$sem] = $sc?->full_description;
                }
                $validScores = array_filter($subScores, fn ($v) => ! is_null($v));
                if (! empty($validScores)) {
                    $studentGrowthData[] = [
                        'subject' => $sub,
                        'scores' => $subScores,
                        'descriptions' => $subDescriptions,
                        'average' => round(array_sum($validScores) / count($validScores), 2),
                    ];
                }
            }
        }

        $totalCohort = 0;
        $eligibleCount = 0;
        if ($selectedClass) {
            $totalCohort = Student::whereHas('schoolClass', function ($q) use ($selectedClass) {
                $q->where('grade', $selectedClass->grade);
            })->where('is_active', true)->count();
            $eligibleCount = (int) round($totalCohort * 0.40);
        }

        return view('rapor_kurnas.growth.index', compact(
            'setting',
            'classes',
            'selectedClassId',
            'selectedClass',
            'students',
            'selectedStudentId',
            'selectedStudent',
            'studentGrowthData',
            'semesterAverages',
            'totalCohort',
            'eligibleCount'
        ));
    }

    public function updateSnbpEligibility(Request $request, Student $student): RedirectResponse
    {
        $user = Auth::user();
        $isAllowed = $this->isCurriculumAdmin($user)
            || $this->isCounselorTeacher($user)
            || ($user?->teacher && $student->schoolClass && $student->schoolClass->homeroom_teacher_id === $user->teacher->id);
        if (! $isAllowed) {
            abort(403, 'Akses pembaruan eligibilitas SNBP hanya untuk Kurikulum, Guru BK, atau Wali Kelas.');
        }

        $validated = $request->validate([
            'is_eligible_snbp' => 'required|boolean',
            'cohort_rank' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        KurnasTranscript::updateOrCreate(
            ['student_id' => $student->id],
            [
                'is_eligible_snbp' => (bool) $validated['is_eligible_snbp'],
                'cohort_rank' => $validated['cohort_rank'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return back()->with('success', "Status Eligibilitas SNBP untuk {$student->name} berhasil diperbarui.");
    }

    /**
     * 12. Mapel Gabungan IPA & IPS Kelas X Fase E (e-Rapor 2025 Hal 44-46 & 60-61)
     */
    public function combinedSubjects(Request $request): View
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Mapel Gabungan hanya untuk Administrator dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $combinedSubjects = KurnasSubjectCombine::orderBy('grade')->orderBy('order_number')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        return view('rapor_kurnas.combined.index', compact('setting', 'combinedSubjects', 'subjects'));
    }

    public function storeCombinedSubject(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Mapel Gabungan hanya untuk Administrator dan Tim Kurikulum.');
        }

        $validated = $request->validate([
            'id' => 'nullable|exists:kurnas_subject_combines,id',
            'grade' => 'required|in:X,XI,XII',
            'combined_name' => 'required|string|max:150',
            'combined_code' => 'required|string|max:30',
            'source_subject_ids' => 'required|array|min:2',
            'source_subject_ids.*' => 'exists:subjects,id',
            'order_number' => 'required|integer',
            'is_active' => 'nullable|boolean',
        ]);

        KurnasSubjectCombine::updateOrCreate(
            ['id' => $request->id],
            [
                'grade' => $validated['grade'],
                'combined_name' => $validated['combined_name'],
                'combined_code' => $validated['combined_code'],
                'source_subject_ids' => $validated['source_subject_ids'],
                'order_number' => $validated['order_number'],
                'is_active' => $request->has('is_active'),
            ]
        );

        return back()->with('success', 'Pengaturan mata pelajaran gabungan berhasil disimpan.');
    }

    public function destroyCombinedSubject(KurnasSubjectCombine $combinedSubject): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Mapel Gabungan hanya untuk Administrator dan Tim Kurikulum.');
        }

        $combinedSubject->delete();

        return back()->with('success', 'Mata pelajaran gabungan berhasil dihapus.');
    }

    /**
     * 13. Transkrip Nilai Ijazah Resmi (e-Rapor SMA 2025 Hal 92-104 & Permendikdasmen No 13/2025)
     */
    public function diplomaTranscripts(Request $request): View
    {
        $user = Auth::user();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        $isGrade12Homeroom = $myHomeroomClass && $myHomeroomClass->grade === 'XII';

        if (! $isCurriculum && ! $isGrade12Homeroom) {
            abort(403, 'Akses Transkrip Nilai Ijazah hanya untuk Administrator Kurikulum dan Wali Kelas XII.');
        }

        $setting = $this->getActiveSetting();
        if (! $isCurriculum && $isGrade12Homeroom) {
            $classes = collect([$myHomeroomClass]);
            $selectedClassId = $myHomeroomClass->id;
            $selectedClass = $myHomeroomClass;
        } else {
            $classes = SchoolClass::where('grade', 'XII')->orderBy('name')->get();
            if ($classes->isEmpty()) {
                $classes = SchoolClass::orderBy('name')->get();
            }
            $selectedClassId = $request->query('class_id', $classes->first()?->id);
            $selectedClass = SchoolClass::find($selectedClassId);
        }

        $students = collect();
        if ($selectedClass) {
            $students = Student::with('kurnasTranscript')
                ->where('class_id', $selectedClass->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        $subjects = Subject::where('is_active', true)->orderBy('name')->get();

        return view('rapor_kurnas.diploma.index', compact(
            'setting',
            'classes',
            'selectedClassId',
            'selectedClass',
            'students',
            'subjects'
        ));
    }

    public function storeDiplomaTranscripts(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        $isGrade12Homeroom = $myHomeroomClass && $myHomeroomClass->grade === 'XII';

        if (! $isCurriculum && ! $isGrade12Homeroom) {
            abort(403, 'Akses Transkrip Nilai Ijazah hanya untuk Administrator Kurikulum dan Wali Kelas XII.');
        }

        $validated = $request->validate([
            'transcripts' => 'required|array',
            'transcripts.*.student_id' => 'required|exists:students,id',
            'transcripts.*.diploma_number' => 'nullable|string|max:100',
            'transcripts.*.transcript_number' => 'nullable|string|max:100',
            'transcripts.*.skl_number' => 'nullable|string|max:100',
            'transcripts.*.graduation_date' => 'nullable|date',
            'transcripts.*.status_graduation' => 'required|in:LULUS,TIDAK LULUS',
            'transcripts.*.average_score' => 'nullable|numeric|min:0|max:100',
        ]);

        foreach ($validated['transcripts'] as $item) {
            $updateData = [
                'diploma_number' => $item['diploma_number'] ?? null,
                'transcript_number' => $item['transcript_number'] ?? null,
                'graduation_date' => $item['graduation_date'] ?? null,
                'status_graduation' => $item['status_graduation'],
                'average_score' => $item['average_score'] ?? null,
            ];
            if (array_key_exists('skl_number', $item)) {
                $updateData['skl_number'] = $item['skl_number'] ?: null;
            }
            KurnasTranscript::updateOrCreate(
                ['student_id' => $item['student_id']],
                $updateData
            );
        }

        return back()->with('success', 'Data nomor ijazah dan status kelulusan peserta didik berhasil diperbarui.');
    }

    public function exportDiplomaTemplate(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        $isGrade12Homeroom = $myHomeroomClass && $myHomeroomClass->grade === 'XII';
        if (! $this->isCurriculumAdmin($user) && ! $isGrade12Homeroom) {
            abort(403, 'Akses ekspor template ijazah hanya untuk Administrator Kurikulum dan Wali Kelas XII.');
        }

        $classId = $request->query('class_id');
        if (! $this->isCurriculumAdmin($user) && $isGrade12Homeroom) {
            $classId = $myHomeroomClass->id;
        }
        $students = Student::with('kurnasTranscript')->where('is_active', true);
        if ($classId) {
            $students->where('class_id', $classId);
        }
        $students = $students->orderBy('name')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_ijazah_transkrip_'.date('Ymd_His').'.csv"',
        ];

        return response()->stream(function () use ($students) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, ['ID_SISWA', 'NIS', 'NISN', 'NAMA_SISWA', 'NOMOR_IJAZAH_NASIONAL', 'NOMOR_TRANSKRIP', 'TANGGAL_KELULUSAN_YYYY-MM-DD', 'NILAI_RATA_RATA_IJAZAH', 'STATUS_KELULUSAN', 'NOMOR_SKL']);

            foreach ($students as $st) {
                $tr = $st->kurnasTranscript;
                fputcsv($file, [
                    $st->id,
                    $st->nis,
                    $st->nisn,
                    $st->name,
                    $tr?->diploma_number ?? '',
                    $tr?->transcript_number ?? '',
                    $tr?->graduation_date?->format('Y-m-d') ?? date('Y-05-05'),
                    $tr?->average_score ?? '',
                    $tr?->status_graduation ?? 'LULUS',
                    $tr?->skl_number ?? '',
                ]);
            }
            fclose($file);
        }, 200, $headers);
    }

    public function importDiplomaData(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403, 'Akses impor data ijazah hanya untuk Administrator dan Tim Kurikulum.');
        }

        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:4096']);
        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (empty($row) || ! isset($row[0])) {
                continue;
            }
            $studentId = (int) $row[0];
            $diplomaNumber = trim($row[4] ?? '');
            $transcriptNumber = trim($row[5] ?? '');
            $graduationDate = trim($row[6] ?? '') ?: null;
            $averageScore = ! empty($row[7]) ? (float) str_replace(',', '.', $row[7]) : null;
            $status = strtoupper(trim($row[8] ?? 'LULUS')) === 'TIDAK LULUS' ? 'TIDAK LULUS' : 'LULUS';
            $sklNumber = trim($row[9] ?? '');

            if ($studentId > 0 && Student::where('id', $studentId)->exists()) {
                $payload = [
                    'diploma_number' => $diplomaNumber ?: null,
                    'transcript_number' => $transcriptNumber ?: null,
                    'graduation_date' => $graduationDate,
                    'average_score' => $averageScore,
                    'status_graduation' => $status,
                ];
                if ($sklNumber !== '') {
                    $payload['skl_number'] = $sklNumber;
                }
                KurnasTranscript::updateOrCreate(
                    ['student_id' => $studentId],
                    $payload
                );
                $imported++;
            }
        }
        fclose($handle);

        return back()->with('success', "Berhasil mengimpor data ijazah & transkrip untuk {$imported} siswa.");
    }

    public function printDiplomaTranscript(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak transkrip ijazah peserta didik ini.');
        }

        $student->loadMissing(['schoolClass', 'parents']);
        $setting = $this->getActiveSetting();
        $transcript = KurnasTranscript::firstOrCreate(['student_id' => $student->id]);
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();
        $subjectGroups = KurnasSubjectGroup::with('subject')
            ->where('is_active', true)
            ->where('is_transcript', true)
            ->orderBy('group_type')
            ->orderBy('order_number')
            ->get();
        if ($subjectGroups->isEmpty()) {
            $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }

        $scoresBySubject = [];
        $courseScores = KurnasCourseScore::with('courseClass.subject')
            ->where('student_id', $student->id)
            ->get();

        foreach ($subjectGroups as $group) {
            $subId = $group->subject_id;
            $matches = $courseScores->filter(fn ($cs) => ($cs->courseClass->subject_id ?? 0) === $subId && $cs->score !== null);
            $avgScore = $matches->isNotEmpty() ? round($matches->avg('score'), 2) : ($transcript->subject_final_scores[$subId]['average'] ?? null);
            $examScore = $transcript->school_exam_scores[$subId] ?? null;

            $finalScore = $avgScore;
            if ($avgScore && $examScore) {
                $finalScore = round(($avgScore * 0.6) + ($examScore * 0.4), 2);
            }

            $scoresBySubject[$subId] = [
                'report_average' => $avgScore,
                'exam_score' => $examScore,
                'final_score' => $finalScore,
            ];
        }

        return view('rapor_kurnas.print.diploma', compact(
            'setting',
            'student',
            'transcript',
            'school',
            'identity',
            'subjectGroups',
            'scoresBySubject'
        ));
    }

    /**
     * 14. Cetak Lembar Buku Induk Siswa Resmi (e-Rapor 2025 Hal 87-91)
     */
    public function printBukuInduk(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak buku induk peserta didik ini.');
        }

        $student->loadMissing(['schoolClass', 'parents']);
        $setting = $this->getActiveSetting();
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();
        $transcript = KurnasTranscript::where('student_id', $student->id)->first();
        $subjectGroups = KurnasSubjectGroup::with('subject')
            ->where('is_active', true)
            ->orderBy('group_type')
            ->orderBy('order_number')
            ->get();
        if ($subjectGroups->isEmpty()) {
            $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }

        $scoresBySubjectSemester = [];
        $allCourseScores = KurnasCourseScore::with('courseClass.subject')
            ->where('student_id', $student->id)
            ->get();

        foreach ($subjectGroups as $group) {
            $subId = $group->subject_id;
            $scoresBySubjectSemester[$subId] = [];
            for ($sem = 1; $sem <= 6; $sem++) {
                $match = $allCourseScores->first(fn ($cs) => ($cs->courseClass->subject_id ?? 0) === $subId && (int) $cs->semester === $sem);
                $scoresBySubjectSemester[$subId][$sem] = $match ? (float) $match->score : ($transcript->subject_final_scores[$subId]['semesters'][$sem] ?? null);
            }
        }

        $attendanceRecords = KurnasHomeroomRecord::where('student_id', $student->id)->get();
        $cumulativeAttendance = [
            'sick' => $attendanceRecords->sum('sick'),
            'permission' => $attendanceRecords->sum('permission'),
            'absent' => $attendanceRecords->sum('absent'),
        ];

        $extracurriculars = KurnasExtracurricularScore::with('extracurricular')
            ->where('student_id', $student->id)
            ->get();

        return view('rapor_kurnas.print.buku_induk', compact(
            'setting',
            'student',
            'school',
            'identity',
            'transcript',
            'subjectGroups',
            'scoresBySubjectSemester',
            'cumulativeAttendance',
            'extracurriculars'
        ));
    }

    /**
     * 15. Portal Siswa / Rapor Mandiri (e-Rapor 2025 Hal 197-199)
     */
    public function myReport(Request $request): View
    {
        $setting = $this->getActiveSetting();
        $user = Auth::user();

        $student = null;
        if ($user && $user->student) {
            $student = $user->student;
        } elseif ($user && $user->parentProfile?->student) {
            $student = $user->parentProfile->student;
        } elseif ($this->isCurriculumAdmin($user)) {
            $student = Student::where('is_active', true)->first();
        }

        $scores = collect();
        $extracurriculars = collect();
        $homeroom = null;
        $cocurricularProjects = collect();

        if ($student) {
            $scores = KurnasCourseScore::with(['courseClass.subject', 'courseClass.teacher'])
                ->where('student_id', $student->id)
                ->where('semester', $setting->semester)
                ->get();

            $extracurriculars = KurnasExtracurricularScore::with('extracurricular')
                ->where('student_id', $student->id)
                ->where('semester', $setting->semester)
                ->get();

            $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)
                ->where('semester', $setting->semester)
                ->first();

            $cocurricularProjects = KurnasCocurricularScore::with('project')
                ->where('student_id', $student->id)
                ->get();
        }

        return view('rapor_kurnas.student.report', compact(
            'setting',
            'student',
            'scores',
            'extracurriculars',
            'homeroom',
            'cocurricularProjects'
        ));
    }

    /**
     * 14. Data Pengguna (Standar e-Rapor SMA: Admin, Guru Mapel, Walas, Siswa)
     */
    public function users(Request $request): View
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403, 'Akses terbatas untuk Administrator e-Rapor.');
        }

        $setting = $this->getActiveSetting();
        $roleFilter = $request->get('role', 'all');
        $search = $request->get('q');

        $query = User::query()->with(['teacher.homeroomClass', 'student.schoolClass']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        $adminRoles = ['super_admin', 'admin', 'kepala_sekolah', 'wakasek_kurikulum', 'kurikulum', 'operator', 'operator_dapodik', 'superadmin', 'headmaster', 'curriculum'];
        $teacherRoles = ['guru', 'bk', 'koordinator_bk', 'guru_bk', 'pembina_ekstra', 'teacher'];
        $studentRoles = ['siswa', 'student'];
        $parentRoles = ['orang_tua'];

        $filterByRoleSet = function ($q, array $roles): void {
            $q->where(function ($sub) use ($roles) {
                $sub->whereIn('role', $roles)
                    ->orWhereHas('roles', fn ($rq) => $rq->whereIn('name', $roles));
            });
        };

        if ($roleFilter === 'admin') {
            $filterByRoleSet($query, $adminRoles);
        } elseif ($roleFilter === 'teacher') {
            $query->where(function ($q) use ($filterByRoleSet, $teacherRoles) {
                $filterByRoleSet($q, $teacherRoles);
                $q->orWhereHas('teacher');
            });
        } elseif ($roleFilter === 'homeroom') {
            $query->whereHas('teacher.homeroomClass');
        } elseif ($roleFilter === 'student') {
            $query->where(function ($q) use ($filterByRoleSet, $studentRoles) {
                $filterByRoleSet($q, $studentRoles);
                $q->orWhereHas('student');
            });
        } elseif ($roleFilter === 'parent') {
            $query->where(function ($q) use ($filterByRoleSet, $parentRoles) {
                $filterByRoleSet($q, $parentRoles);
                $q->orWhereHas('parentProfile');
            });
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        $stats = [
            'total' => User::count(),
            'admin' => User::where(fn ($q) => $filterByRoleSet($q, $adminRoles))->count(),
            'teacher' => Teacher::where('is_active', true)->count(),
            'homeroom' => SchoolClass::whereNotNull('homeroom_teacher_id')->count(),
            'student' => Student::where('is_active', true)->count(),
        ];

        return view('rapor_kurnas.users.index', compact('setting', 'users', 'roleFilter', 'search', 'stats'));
    }

    /**
     * 15. Data Referensi Terpadu e-Rapor SMA (Sekolah, Guru, Siswa, Kelas, Mapel, Pembelajaran, Ekskul, Logo, Titimangsa)
     */
    public function references(Request $request): View
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403, 'Akses terbatas untuk Administrator Referensi e-Rapor.');
        }

        $setting = $this->getActiveSetting();
        $tab = $request->get('tab', 'sekolah');
        $search = $request->get('q');

        $schoolIdentity = SchoolIdentity::current();
        $academicYear = $setting->academicYear ?: AcademicYear::first();

        // Data berdasarkan Tab
        $teachers = collect();
        $students = collect();
        $classes = collect();
        $subjects = collect();
        $courses = collect();
        $extracurriculars = collect();
        $subjectGroupMap = collect();
        $homeroomClasses = collect();

        switch ($tab) {
            case 'guru':
                $q = Teacher::query()->orderBy('name');
                if ($search) {
                    $q->where(fn ($sub) => $sub->where('name', 'like', "%$search%")->orWhere('nip', 'like', "%$search%"));
                }
                $teachers = $q->paginate(25)->withQueryString();
                break;

            case 'siswa':
                $q = Student::with(['schoolClass', 'parents'])->orderBy('name');
                if ($search) {
                    $q->where(fn ($sub) => $sub->where('name', 'like', "%$search%")->orWhere('nisn', 'like', "%$search%")->orWhere('nis', 'like', "%$search%"));
                }
                if ($request->get('class_id')) {
                    $q->where('class_id', $request->get('class_id'));
                }
                $students = $q->paginate(25)->withQueryString();
                break;

            case 'kelas':
                $classes = SchoolClass::with(['homeroomTeacher', 'teacher', 'students'])->orderBy('grade')->orderBy('name')->get();
                break;

            case 'mapel':
                $q = Subject::query()->orderBy('name');
                if ($search) {
                    $q->where('name', 'like', "%$search%");
                }
                $subjects = $q->paginate(25)->withQueryString();
                $subjectGroupMap = KurnasSubjectGroup::all()->keyBy('subject_id');
                break;

            case 'pembelajaran':
                $q = CourseClass::with(['schoolClass', 'subject', 'teacher'])
                    ->where('academic_year_id', $academicYear?->id);
                if ($request->get('class_id')) {
                    $q->where('class_id', $request->get('class_id'));
                }
                if ($search) {
                    $q->whereHas('subject', fn ($sq) => $sq->where('name', 'like', "%$search%"));
                }
                $courses = $q->paginate(25)->withQueryString();
                break;

            case 'ekskul':
                $extracurriculars = Extracurricular::with(['teacher', 'teachers'])->withCount('students')->orderBy('name')->get();
                break;

            case 'logottd':
                $homeroomClasses = SchoolClass::with('homeroomTeacher')->orderBy('grade')->orderBy('name')->get();
                break;
        }

        $allClasses = SchoolClass::orderBy('name')->get();
        $allTeachers = Teacher::where('is_active', true)->orderBy('name')->get();
        $allSubjects = Subject::orderBy('name')->get();

        return view('rapor_kurnas.references.index', compact(
            'setting',
            'tab',
            'search',
            'schoolIdentity',
            'teachers',
            'students',
            'classes',
            'subjects',
            'courses',
            'extracurriculars',
            'subjectGroupMap',
            'homeroomClasses',
            'allClasses',
            'allTeachers',
            'allSubjects'
        ));
    }

    /**
     * Sinkronkan Data Referensi dari Master Data Sekolah SIS-SMA1LE (Tanpa Dapodik)
     */
    public function syncFromMasterData(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $target = $request->get('target', 'all');
        $setting = $this->getActiveSetting();
        $messages = [];

        if ($target === 'school' || $target === 'all') {
            $identity = SchoolIdentity::current();
            $setting->update([
                'headmaster_name' => $identity->headmaster_name ?: $setting->headmaster_name,
                'headmaster_nip' => $identity->headmaster_nip ?: $setting->headmaster_nip,
                'headmaster_signature' => $setting->headmaster_signature ?: $identity->signature_path,
                'school_stamp' => $setting->school_stamp ?: $identity->stamp_path,
            ]);
            $messages[] = 'Data Sekolah & Kepala Sekolah berhasil disinkronkan dari Master Data Identitas Sekolah.';
        }

        if ($target === 'subjects' || $target === 'all') {
            $syncedSubjects = $this->syncSubjectGroupsFromMasterHelper();
            $messages[] = "Kelompok mapel disinkronkan ({$syncedSubjects} mapel baru dipetakan).";
        }

        if ($target === 'courses' || $target === 'all') {
            $academicYear = $setting->academicYear ?: (AcademicYear::where('is_active', true)->first() ?: AcademicYear::first());
            $kbmResult = KbmScheduleService::syncOfficialSchedule($academicYear, false);
            $messages[] = "Berhasil menyinkronkan data Pembelajaran resmi dari Jadwal KBM ({$kbmResult['created']} dibuat, {$kbmResult['updated']} diperbarui untuk {$kbmResult['total_classes']} rombel).";
        }

        return back()->with('success', implode(' ', $messages) ?: 'Sinkronisasi dari Master Data berhasil!');
    }

    /**
     * Sinkronisasi Mapping Kelompok Mapel dari Master Subject SIS-SMA1LE
     */
    protected function syncSubjectGroupsFromMasterHelper(): int
    {
        $subjects = Subject::where('is_active', true)->orderBy('id')->get();
        $maxOrder = (int) KurnasSubjectGroup::max('order_number');
        $created = 0;

        foreach ($subjects as $sub) {
            $groupRaw = strtolower((string) $sub->group);
            $groupType = match (true) {
                str_contains($groupRaw, 'pilihan') => 'B',
                str_contains($groupRaw, 'lokal') || str_contains($groupRaw, 'muatan') => 'C',
                default => 'A',
            };

            $shortName = $sub->code ?: Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $sub->name), 10, ''));
            $group = KurnasSubjectGroup::firstOrCreate(
                ['subject_id' => $sub->id],
                [
                    'group_type' => $groupType,
                    'order_number' => ++$maxOrder,
                    'display_name' => $sub->name,
                    'short_name' => $shortName,
                    'is_transcript' => true,
                    'is_active' => true,
                ]
            );

            if ($group->wasRecentlyCreated) {
                $created++;
            } elseif (empty($group->short_name)) {
                $group->update(['short_name' => $shortName]);
            }
        }

        return $created;
    }

    /**
     * Sinkronkan Kelompok Mapel dari Master Data Mata Pelajaran SIS-SMA1LE
     */
    public function syncSubjectGroupsFromMaster(): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses sinkronisasi mapel hanya untuk Administrator dan Tim Kurikulum.');
        }

        $created = $this->syncSubjectGroupsFromMasterHelper();

        return back()->with('success', "Sinkronisasi Mapel Master selesai. {$created} mapel baru ditambahkan ke struktur rapor.");
    }

    /**
     * Perbarui Data Identitas Sekolah & Kepala Sekolah (seperti Edit Data KS di e-Rapor SMA)
     */
    public function updateSchoolHeadmaster(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses perubahan data sekolah & kepala sekolah hanya untuk Administrator dan Tim Kurikulum.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'npsn' => 'nullable|string|max:30',
            'nss' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'website' => 'nullable|string|max:150',
            'headmaster_name' => 'required|string|max:150',
            'headmaster_nip' => 'nullable|string|max:50',
        ]);

        $identity = SchoolIdentity::current();
        $identity->update($validated);

        $setting = $this->getActiveSetting();
        $setting->update([
            'headmaster_name' => $validated['headmaster_name'],
            'headmaster_nip' => $validated['headmaster_nip'] ?? $setting->headmaster_nip,
            'report_place' => $validated['city'] ?: $setting->report_place,
        ]);

        return back()->with('success', 'Data Satuan Pendidikan dan Kepala Sekolah berhasil diperbarui.');
    }

    /**
     * Perbarui Data Pelengkap Siswa dari Modul Rapor Kurnas (Admin & Wali Kelas)
     */
    public function updateStudentComplement(Request $request, Student $student): RedirectResponse
    {
        $user = Auth::user();
        $isAllowed = $this->isCurriculumAdmin($user)
            || ($user?->teacher && $student->schoolClass?->homeroom_teacher_id === $user->teacher->id);
        if (! $isAllowed) {
            abort(403, 'Hanya Administrator Kurikulum atau Wali Kelas siswa bersangkutan yang dapat mengubah Pelengkap Siswa.');
        }

        $validated = $request->validate([
            'birth_place' => 'nullable|string|max:100',
            'birth_date' => 'nullable|date',
            'religion' => 'nullable|string|max:30',
            'nik' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
            'admission_date' => 'nullable|date',
            'admission_class' => 'nullable|string|max:30',
            'previous_school' => 'nullable|string|max:150',
            'living_with' => 'nullable|string|max:100',
            'child_order' => 'nullable|integer|min:1|max:20',
            'father_name' => 'nullable|string|max:150',
            'mother_name' => 'nullable|string|max:150',
            'father_occupation' => 'nullable|string|max:100',
            'mother_occupation' => 'nullable|string|max:100',
            'parent_address' => 'nullable|string|max:500',
            'guardian_name' => 'nullable|string|max:150',
            'guardian_phone' => 'nullable|string|max:30',
            'guardian_occupation' => 'nullable|string|max:100',
            'guardian_address' => 'nullable|string|max:500',
        ]);

        $studentFields = collect($validated)->only([
            'birth_place', 'birth_date', 'religion', 'nik', 'address', 'phone',
            'admission_date', 'admission_class', 'previous_school', 'living_with',
            'child_order', 'father_name', 'mother_name',
        ])->toArray();
        $student->update($studentFields);

        if (! empty($validated['father_name']) || ! empty($validated['father_occupation']) || ! empty($validated['parent_address'])) {
            $father = $student->parents()->firstOrNew(['relation_type' => 'AYAH']);
            $father->fill([
                'name' => $validated['father_name'] ?? $father->name ?? $student->father_name ?? 'Ayah Kandung',
                'occupation' => $validated['father_occupation'] ?? $father->occupation,
                'address' => $validated['parent_address'] ?? $father->address,
            ]);
            $father->save();
        }

        if (! empty($validated['mother_name']) || ! empty($validated['mother_occupation']) || ! empty($validated['parent_address'])) {
            $mother = $student->parents()->firstOrNew(['relation_type' => 'IBU']);
            $mother->fill([
                'name' => $validated['mother_name'] ?? $mother->name ?? $student->mother_name ?? 'Ibu Kandung',
                'occupation' => $validated['mother_occupation'] ?? $mother->occupation,
                'address' => $validated['parent_address'] ?? $mother->address,
            ]);
            $mother->save();
        }

        if (! empty($validated['guardian_name'])) {
            $guardian = $student->parents()->firstOrNew(['relation_type' => 'WALI']);
            $guardian->fill([
                'name' => $validated['guardian_name'],
                'phone' => $validated['guardian_phone'] ?? $guardian->phone,
                'occupation' => $validated['guardian_occupation'] ?? $guardian->occupation,
                'address' => $validated['guardian_address'] ?? $guardian->address,
            ]);
            $guardian->save();
        }

        return back()->with('success', "Data pelengkap peserta didik {$student->name} berhasil diperbarui.");
    }

    /**
     * Tambah Data Referensi Manual (Jika belum ada di Master Data)
     */
    public function storeManualReference(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $type = $request->input('type');

        switch ($type) {
            case 'teacher':
                $validated = $request->validate([
                    'title_prefix' => 'nullable|string|max:30',
                    'name' => 'required|string|max:150',
                    'title_suffix' => 'nullable|string|max:50',
                    'nip' => 'nullable|string|max:30',
                    'nuptk' => 'nullable|string|max:30',
                    'gender' => 'required|in:L,P',
                    'employment_type' => 'nullable|string|max:50',
                ]);
                Teacher::create([
                    'title_prefix' => $validated['title_prefix'] ?: null,
                    'name' => $validated['name'],
                    'title_suffix' => $validated['title_suffix'] ?: null,
                    'nip' => $validated['nip'] ?: null,
                    'nuptk' => $validated['nuptk'] ?: null,
                    'gender' => $validated['gender'],
                    'employment_type' => $validated['employment_type'] ?: 'Guru',
                    'is_active' => true,
                ]);

                return back()->with('success', "Guru/PTK {$validated['name']} berhasil ditambahkan secara manual.");

            case 'student':
                $validated = $request->validate([
                    'name' => 'required|string|max:150',
                    'nis' => 'nullable|string|max:30',
                    'nisn' => 'nullable|string|max:20',
                    'gender' => 'required|in:L,P',
                    'school_class_id' => 'required|exists:school_classes,id',
                ]);
                Student::create([
                    'name' => $validated['name'],
                    'nis' => $validated['nis'] ?: null,
                    'nisn' => $validated['nisn'] ?: null,
                    'gender' => $validated['gender'],
                    'class_id' => $validated['school_class_id'],
                    'status' => 'Aktif',
                    'is_active' => true,
                ]);

                return back()->with('success', "Peserta didik {$validated['name']} berhasil ditambahkan secara manual.");

            case 'subject':
                $validated = $request->validate([
                    'name' => 'required|string|max:150',
                    'code' => 'required|string|max:50',
                    'group' => 'nullable|string|max:50',
                ]);
                Subject::create([
                    'name' => $validated['name'],
                    'code' => $validated['code'],
                    'group' => $request->input('group', $request->input('category', 'Umum')),
                    'is_active' => true,
                ]);

                return back()->with('success', "Mata pelajaran {$validated['name']} berhasil ditambahkan secara manual.");

            case 'school_class':
                $validated = $request->validate([
                    'name' => 'required|string|max:50',
                    'grade' => 'required|in:X,XI,XII',
                    'homeroom_teacher_id' => 'nullable|exists:teachers,id',
                ]);
                $class = SchoolClass::create($validated);
                if (! empty($class->homeroom_teacher_id)) {
                    $homeroomTeacher = Teacher::with('user')->find($class->homeroom_teacher_id);
                    if ($homeroomTeacher) {
                        app(UserRoleSyncService::class)->syncForTeacher($homeroomTeacher, true);
                    }
                }

                return back()->with('success', "Rombel/Kelas {$validated['name']} berhasil ditambahkan.");

            case 'course_class':
                $validated = $request->validate([
                    'class_id' => 'required|exists:school_classes,id',
                    'subject_id' => 'required|exists:subjects,id',
                    'teacher_id' => 'nullable|exists:teachers,id',
                ]);
                $setting = $this->getActiveSetting();
                $academicYearId = $setting->academic_year_id ?? AcademicYear::where('is_active', true)->first()?->id ?? 1;
                CourseClass::create([
                    'class_id' => $validated['class_id'],
                    'subject_id' => $validated['subject_id'],
                    'teacher_id' => $validated['teacher_id'] ?: null,
                    'academic_year_id' => $academicYearId,
                    'kktp' => 75,
                    'is_active' => true,
                    'weight_material' => 30.0,
                    'weight_assignment' => 30.0,
                    'weight_quiz' => 20.0,
                    'weight_attendance' => 20.0,
                ]);

                return back()->with('success', 'Mapping pembelajaran baru berhasil ditambahkan.');

            case 'extracurricular':
                $validated = $request->validate([
                    'name' => 'required|string|max:150',
                    'category' => 'nullable|string|max:100',
                    'teacher_id' => 'nullable|exists:teachers,id',
                ]);
                $code = 'EKS-'.strtoupper(Str::slug($validated['name'], ''));
                if (strlen($code) > 20) {
                    $code = substr($code, 0, 20);
                }
                $extra = Extracurricular::create([
                    'name' => $validated['name'],
                    'code' => $code,
                    'category' => $validated['category'] ?: 'Umum',
                    'teacher_id' => $validated['teacher_id'] ?: null,
                    'is_active' => true,
                ]);
                if (! empty($extra->teacher_id)) {
                    $extra->teachers()->sync([$extra->teacher_id => ['role' => 'Pembina Utama']]);
                    $pembinaTeacher = Teacher::with('user')->find($extra->teacher_id);
                    if ($pembinaTeacher) {
                        app(UserRoleSyncService::class)->syncForTeacher($pembinaTeacher, true);
                    }
                }

                return back()->with('success', "Kegiatan ekstrakurikuler {$validated['name']} berhasil ditambahkan.");

            default:
                return back()->with('error', 'Tipe referensi tidak valid.');
        }
    }

    public function updateManualReference(Request $request, string $type, int $id): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        switch ($type) {
            case 'teacher':
                $teacher = Teacher::findOrFail($id);
                $validated = $request->validate([
                    'title_prefix' => 'nullable|string|max:30',
                    'name' => 'required|string|max:150',
                    'title_suffix' => 'nullable|string|max:50',
                    'nip' => 'nullable|string|max:30',
                    'nuptk' => 'nullable|string|max:30',
                    'gender' => 'required|in:L,P',
                    'employment_type' => 'nullable|string|max:50',
                ]);
                $teacher->update([
                    'title_prefix' => $validated['title_prefix'] ?: null,
                    'name' => $validated['name'],
                    'title_suffix' => $validated['title_suffix'] ?: null,
                    'nip' => $validated['nip'] ?: null,
                    'nuptk' => $validated['nuptk'] ?: null,
                    'gender' => $validated['gender'],
                    'employment_type' => $validated['employment_type'] ?: $teacher->employment_type,
                ]);

                return back()->with('success', "Data Guru {$teacher->name} berhasil diperbarui.");

            case 'student':
                $student = Student::findOrFail($id);
                $validated = $request->validate([
                    'name' => 'required|string|max:150',
                    'nis' => 'nullable|string|max:30',
                    'nisn' => 'nullable|string|max:20',
                    'gender' => 'required|in:L,P',
                    'class_id' => 'nullable|exists:school_classes,id',
                ]);
                $student->update([
                    'name' => $validated['name'],
                    'nis' => $validated['nis'] ?: null,
                    'nisn' => $validated['nisn'] ?: null,
                    'gender' => $validated['gender'],
                    'class_id' => $validated['class_id'] ?? $student->class_id,
                ]);

                return back()->with('success', "Data Siswa {$student->name} berhasil diperbarui.");

            case 'subject':
                $subject = Subject::findOrFail($id);
                $validated = $request->validate([
                    'name' => 'required|string|max:150',
                    'code' => 'required|string|max:50',
                    'group' => 'nullable|string|max:50',
                ]);
                $subject->update([
                    'name' => $validated['name'],
                    'code' => $validated['code'],
                    'group' => $request->input('group', $request->input('category', $subject->group)),
                ]);

                return back()->with('success', "Data Mata Pelajaran {$subject->name} berhasil diperbarui.");

            case 'school_class':
                $cls = SchoolClass::findOrFail($id);
                $validated = $request->validate([
                    'name' => 'required|string|max:50',
                    'grade' => 'required|in:X,XI,XII',
                    'homeroom_teacher_id' => 'nullable|exists:teachers,id',
                ]);
                $previousTeacherId = $cls->homeroom_teacher_id;
                $cls->update([
                    'name' => $validated['name'],
                    'grade' => $validated['grade'],
                    'homeroom_teacher_id' => $validated['homeroom_teacher_id'] ?: null,
                ]);
                $teacherIdsToSync = array_values(array_unique(array_filter([
                    $previousTeacherId,
                    $cls->homeroom_teacher_id,
                ])));
                if (! empty($teacherIdsToSync)) {
                    foreach (Teacher::with('user')->whereIn('id', $teacherIdsToSync)->get() as $homeroomTeacher) {
                        app(UserRoleSyncService::class)->syncForTeacher($homeroomTeacher, true);
                    }
                }

                return back()->with('success', "Data Rombel {$cls->name} berhasil diperbarui.");

            case 'course_class':
                $course = CourseClass::findOrFail($id);
                $validated = $request->validate([
                    'teacher_id' => 'nullable|exists:teachers,id',
                    'class_id' => 'required|exists:school_classes,id',
                    'subject_id' => 'required|exists:subjects,id',
                ]);
                $course->update([
                    'teacher_id' => $validated['teacher_id'] ?: null,
                    'class_id' => $validated['class_id'],
                    'subject_id' => $validated['subject_id'],
                ]);

                return back()->with('success', 'Data Pembelajaran (Rombel-Mapel-Pengampu) berhasil diperbarui.');

            case 'extracurricular':
                $extra = Extracurricular::findOrFail($id);
                $validated = $request->validate([
                    'name' => 'required|string|max:150',
                    'category' => 'nullable|string|max:100',
                    'teacher_id' => 'nullable|exists:teachers,id',
                ]);
                $previousTeacherId = $extra->teacher_id;
                $extra->update($validated);
                $newTeacherId = $extra->teacher_id;
                if ($previousTeacherId !== $newTeacherId) {
                    if ($previousTeacherId) {
                        $extra->teachers()->detach($previousTeacherId);
                    }
                    if ($newTeacherId) {
                        $extra->teachers()->syncWithoutDetaching([$newTeacherId => ['role' => 'Pembina Utama']]);
                    }
                }
                $teacherIdsToSync = array_values(array_unique(array_filter([$previousTeacherId, $newTeacherId])));
                if (! empty($teacherIdsToSync)) {
                    foreach (Teacher::with('user')->whereIn('id', $teacherIdsToSync)->get() as $pembinaTeacher) {
                        app(UserRoleSyncService::class)->syncForTeacher($pembinaTeacher, true);
                    }
                }

                return back()->with('success', "Data Ekstrakurikuler {$extra->name} berhasil diperbarui.");

            default:
                return back()->with('error', 'Tipe referensi tidak valid.');
        }
    }

    public function destroyManualReference(string $type, int $id): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        switch ($type) {
            case 'teacher':
                $item = Teacher::findOrFail($id);
                $name = $item->name;
                $item->delete();

                return back()->with('success', "Data Guru {$name} berhasil dihapus.");

            case 'student':
                $item = Student::findOrFail($id);
                $name = $item->name;
                $item->delete();

                return back()->with('success', "Data Siswa {$name} berhasil dihapus.");

            case 'subject':
                $item = Subject::findOrFail($id);
                $name = $item->name;
                $item->delete();

                return back()->with('success', "Mata Pelajaran {$name} berhasil dihapus.");

            case 'school_class':
                $item = SchoolClass::findOrFail($id);
                $name = $item->name;
                $item->delete();

                return back()->with('success', "Rombel Kelas {$name} berhasil dihapus.");

            case 'course_class':
                $item = CourseClass::findOrFail($id);
                $item->delete();

                return back()->with('success', 'Data Pembelajaran berhasil dihapus.');

            case 'extracurricular':
                $item = Extracurricular::findOrFail($id);
                $name = $item->name;
                $item->delete();

                return back()->with('success', "Ekstrakurikuler {$name} berhasil dihapus.");

            default:
                return back()->with('error', 'Tipe referensi tidak valid.');
        }
    }

    public function syncKbmSchedule(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $reset = $request->boolean('reset');
        $setting = $this->getActiveSetting();
        $academicYear = $setting->academicYear ?: (AcademicYear::where('is_active', true)->first() ?: AcademicYear::first());

        $res = KbmScheduleService::syncOfficialSchedule($academicYear, $reset);

        $msg = $reset
            ? "Data Pembelajaran lama telah dibersihkan! Berhasil memetakan ulang secara bersih {$res['created']} data pembelajaran dari Jadwal KBM Resmi SMAN 1 Lengkong 2026/2027 untuk {$res['total_classes']} rombel dan {$res['total_teachers']} guru pengampu."
            : "Sinkronisasi Jadwal KBM Resmi SMAN 1 Lengkong 2026/2027 Berhasil! {$res['created']} rombel mapel dibuat baru, {$res['updated']} diperbarui sesuai jadwal.";

        return back()->with('success', $msg);
    }

    /**
     * Hapus Semua Data Pembelajaran Lama & Ganti Bersih dengan Jadwal KBM Resmi
     */
    public function resetAndSyncKbm(Request $request): RedirectResponse
    {
        $request->merge(['reset' => true]);

        return $this->syncKbmSchedule($request);
    }

    public function uploadKbmSchedule(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120',
        ]);

        $setting = $this->getActiveSetting();
        $file = $request->file('file');

        try {
            $res = KbmScheduleService::importFromUploadedFile($file, $setting->academic_year_id ?? 1, $setting->semester ?? '1');

            return back()->with('success', "Berhasil mengimpor {$res['imported']} data jadwal KBM dan pembelajaran.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses file jadwal: '.$e->getMessage());
        }
    }

    public function generateDefaultLearningGoals(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pengajar dan Administrator.');
        }

        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'grade' => 'required|string|max:10',
            'semester' => 'required|string|max:10',
            'redirect_course' => 'nullable|integer',
        ]);

        if (! $this->isCurriculumAdmin($user)) {
            $teachesSubject = $user?->teacher && CourseClass::where('subject_id', $validated['subject_id'])
                ->where('teacher_id', $user->teacher->id)
                ->exists();
            if (! $teachesSubject) {
                abort(403, 'Anda hanya dapat membuat TP untuk mata pelajaran yang Anda ampu.');
            }
        }

        $teacherId = $user?->teacher?->id;
        $count = KbmScheduleService::generateDefaultLearningGoals(
            (int) $validated['subject_id'],
            $validated['grade'],
            $validated['semester'],
            $teacherId
        );

        if (! empty($validated['redirect_course'])) {
            return redirect()->route('rapor_kurnas.scores', ['course_class_id' => $validated['redirect_course']])
                ->with('success', "Berhasil men-generate {$count} Tujuan Pembelajaran (TP) Standar Kurikulum Nasional untuk mata pelajaran ini.");
        }

        return back()->with('success', "Berhasil men-generate {$count} Tujuan Pembelajaran (TP) Standar Kurikulum Nasional.");
    }

    /**
     * Sinkronkan / Tarik Tujuan Pembelajaran (TP) dari Modul Master CP & ATP LMS
     */
    public function syncLearningGoalsFromLms(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses terbatas untuk Pengajar dan Administrator.');
        }

        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'grade' => 'required|in:X,XI,XII',
            'semester' => 'required|in:1,2',
            'redirect_course' => 'nullable|integer',
        ]);

        if (! $this->isCurriculumAdmin($user)) {
            $teachesSubject = $user?->teacher && CourseClass::where('subject_id', $validated['subject_id'])
                ->where('teacher_id', $user->teacher->id)
                ->exists();
            if (! $teachesSubject) {
                abort(403, 'Anda hanya dapat menarik TP LMS untuk mata pelajaran yang Anda ampu.');
            }
        }

        $fase = in_array(strtoupper($validated['grade']), ['XI', 'XII'], true) ? 'F' : 'E';
        $targetSemester = (string) $validated['semester'];

        $lmsObjectives = LearningObjective::with('outcome')
            ->where('subject_id', $validated['subject_id'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $createdCount = 0;
        foreach ($lmsObjectives as $lo) {
            $outcomeGrade = strtoupper(trim((string) ($lo->outcome?->grade_level ?? '')));
            $outcomePhase = strtoupper(trim((string) ($lo->outcome?->phase ?? '')));
            if ($outcomeGrade !== '' && $outcomeGrade !== strtoupper($validated['grade'])) {
                continue;
            }
            if ($outcomeGrade === '' && $outcomePhase !== '' && $outcomePhase !== $fase) {
                continue;
            }

            $loSem = strtolower(trim((string) ($lo->target_semester ?? '')));
            if ($loSem !== '') {
                $normalizedSem = in_array($loSem, ['2', 'genap'], true) ? '2' : (in_array($loSem, ['1', 'ganjil'], true) ? '1' : $loSem);
                if ($normalizedSem !== $targetSemester) {
                    continue;
                }
            }

            $rawText = trim((string) ($lo->competency ?: $lo->description ?: $lo->title));
            if ($rawText === '') {
                continue;
            }

            $cleaned = preg_replace('/^(peserta didik\s+)?(diharapkan\s+)?(dapat|mampu)\s+/i', '', $rawText) ?? $rawText;
            $cleaned = trim($cleaned);
            if ($cleaned === '') {
                $cleaned = $rawText;
            }
            $desc = mb_strtolower(mb_substr($cleaned, 0, 1)).mb_substr($cleaned, 1);
            $code = trim((string) ($lo->tp_code ?: 'TP-LMS-'.$lo->id));

            $goal = KurnasLearningGoal::firstOrCreate(
                [
                    'subject_id' => (int) $validated['subject_id'],
                    'fase' => $fase,
                    'grade' => $validated['grade'],
                    'semester' => $targetSemester,
                    'code' => $code,
                ],
                [
                    'teacher_id' => $lo->teacher_id ?: $user?->teacher?->id,
                    'description' => $desc,
                    'is_active' => true,
                ]
            );

            if ($goal->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        if (! empty($validated['redirect_course'])) {
            return redirect()->route('rapor_kurnas.scores', ['course_class_id' => $validated['redirect_course']])
                ->with('success', "Berhasil menarik {$createdCount} Tujuan Pembelajaran (TP) dari Master CP & ATP LMS.");
        }

        return back()->with('success', "Berhasil menarik {$createdCount} Tujuan Pembelajaran (TP) baru dari Master CP & ATP LMS.");
    }

    /**
     * 16. Pusat Backup & Restore e-Rapor SMA (Direct Sync & File Exchange)
     */
    public function backupRestoreView(EraporBridgeService $bridge): View
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403, 'Akses terbatas untuk Administrator e-Rapor.');
        }

        $setting = $this->getActiveSetting();
        $connStatus = $bridge->checkConnection();
        $eraporStats = $connStatus['database_connected'] ? $bridge->getEraporStats() : [];

        $localStats = [
            'teachers' => Teacher::where('is_active', true)->count(),
            'students' => Student::where('is_active', true)->count(),
            'classes' => SchoolClass::count(),
            'subjects' => Subject::count(),
            'courses' => CourseClass::count(),
            'scores' => KurnasCourseScore::whereNotNull('score')->count(),
            'learning_goals' => KurnasLearningGoal::count(),
            'homeroom' => KurnasHomeroomRecord::count(),
            'cocurricular' => KurnasCocurricularScore::count(),
        ];

        return view('rapor_kurnas.backup_restore.index', compact(
            'setting',
            'connStatus',
            'eraporStats',
            'localStats'
        ));
    }

    /**
     * Direct Sync 1-Klik: Tarik data dari e-Rapor SMA lokal (PostgreSQL port 54945) ke Rapor Kurnas
     */
    public function directSyncFromErapor(EraporBridgeService $bridge): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        try {
            $result = $bridge->importFromErapor();

            return back()->with('success', $result['message'])->with('sync_logs', $result['logs']);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menyinkronkan data dari e-Rapor SMA: '.$e->getMessage());
        }
    }

    /**
     * Direct Sync 1-Klik: Kirim data dari Rapor Kurnas ke e-Rapor SMA lokal (PostgreSQL port 54945)
     */
    public function directSyncToErapor(EraporBridgeService $bridge): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        try {
            $result = $bridge->exportToErapor();

            return back()->with('success', $result['message'])->with('sync_logs', $result['logs']);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengirim data ke e-Rapor SMA: '.$e->getMessage());
        }
    }

    /**
     * Download Backup File SQL Kompatibel e-Rapor SMA
     */
    public function exportSqlBackup(EraporBridgeService $bridge)
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        try {
            $filePath = $bridge->dumpSqlBackup();

            return response()->download($filePath, basename($filePath));
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membuat file backup SQL: '.$e->getMessage());
        }
    }

    /**
     * Download Backup File .xsp Resmi e-Rapor SMA
     */
    public function exportXspBackup(EraporBridgeService $bridge)
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        try {
            $filePath = $bridge->getLatestXspBackup();

            return response()->download($filePath, basename($filePath));
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membuat file backup .xsp: '.$e->getMessage());
        }
    }

    /**
     * Upload & Restore File Backup e-Rapor SMA (.sql atau .xsp)
     */
    public function restoreFromUpload(Request $request, EraporBridgeService $bridge): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $request->validate([
            'backup_file' => 'required|file|max:150000', // maks 150MB
        ]);

        $file = $request->file('backup_file');
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, ['sql', 'xsp', 'zip'])) {
            return back()->with('error', 'Format file tidak didukung. Harap upload file .sql atau .xsp resmi e-Rapor SMA.');
        }

        $tempPath = $file->storeAs('temp_uploads', 'restore_'.time().'.'.$ext);
        $fullPath = storage_path('app/'.$tempPath);

        try {
            $res = $bridge->restoreFromFile($fullPath);
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }

            return back()->with('success', $res['message'])->with('sync_logs', $res['import_logs'] ?? []);
        } catch (\Exception $e) {
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }

            return back()->with('error', 'Gagal memulihkan file backup: '.$e->getMessage());
        }
    }

    /**
     * 17. Cetak Rapor Tengah Semester (PTS/STS) Resmi Kurikulum Merdeka
     */
    public function printPts(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak rapor tengah semester peserta didik ini.');
        }

        $student->loadMissing(['schoolClass.homeroomTeacher', 'parents']);
        $setting = $this->getActiveSetting();
        $schoolClass = $student->schoolClass;
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        $scores = KurnasCourseScore::with(['courseClass.subject'])
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->get();

        $homeroom = KurnasHomeroomRecord::where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->first();

        return view('rapor_kurnas.print.pts', compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity',
            'scores',
            'homeroom'
        ));
    }

    /**
     * 18. Cetak Leger Rapor Tengah Semester (Leger PTS)
     */
    public function printLegerPts(SchoolClass $schoolClass): View
    {
        if (! $this->canAccessClassReport(Auth::user(), $schoolClass)) {
            abort(403, 'Anda tidak memiliki akses ke leger tengah semester kelas ini.');
        }

        $schoolClass->loadMissing('homeroomTeacher');
        $setting = $this->getActiveSetting();
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();

        $students = Student::where('class_id', $schoolClass->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $courseClasses = CourseClass::with('subject')
            ->where('class_id', $schoolClass->id)
            ->get();

        $scores = KurnasCourseScore::whereIn('course_class_id', $courseClasses->pluck('id'))
            ->where('semester', $setting->semester)
            ->get()
            ->groupBy('student_id');

        $homerooms = KurnasHomeroomRecord::where('school_class_id', $schoolClass->id)
            ->where('semester', $setting->semester)
            ->get()
            ->keyBy('student_id');

        return view('rapor_kurnas.print.leger_pts', compact(
            'setting',
            'schoolClass',
            'school',
            'identity',
            'students',
            'courseClasses',
            'scores',
            'homerooms'
        ));
    }
}
