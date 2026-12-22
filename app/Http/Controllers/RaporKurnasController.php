<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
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
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\EraporBridgeService;
use App\Services\EraporWebSyncService;
use App\Services\KurnasScoreExcelService;
use App\Services\UserRoleSyncService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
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
     * Hak akses manajemen Master Tema, Kegiatan & Kelompok Kokurikuler (hanya Wakasek Kurikulum & Admin).
     */
    protected function canManageCocurricularSetup(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum();
    }

    /**
     * Alias kompatibilitas setup Kokurikuler.
     */
    protected function canManageCocurricular(?User $user = null): bool
    {
        return $this->canManageCocurricularSetup($user);
    }

    /**
     * Apakah guru ditunjuk sebagai Koordinator Kelompok Kokurikuler.
     */
    protected function isCocurricularCoordinator(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        $teacherId = $u?->teacher?->id;
        if (! $teacherId) {
            return false;
        }

        return KurnasCocurricularProject::where('coordinator_teacher_id', $teacherId)->exists();
    }

    /**
     * Daftar ID kelas yang dapat dinilai capaian Kokurikulernya oleh user (Wali Kelas / Koordinator Kokurikuler).
     *
     * @return Collection<int, int>
     */
    protected function cocurricularAssessableClassIds(?User $user = null, ?KurnasCocurricularProject $project = null): Collection
    {
        $u = $user ?? Auth::user();
        if (! $u || $this->isStudentOrParent($u)) {
            return collect();
        }

        $teacherId = $u->teacher?->id;
        if (! $teacherId) {
            return collect();
        }

        $classIds = SchoolClass::where('homeroom_teacher_id', $teacherId)->pluck('id')->map(fn ($id): int => (int) $id);

        if ($project && (int) ($project->coordinator_teacher_id ?? 0) === (int) $teacherId) {
            if ($project->school_class_id) {
                $classIds->push((int) $project->school_class_id);
            } elseif ($project->grade) {
                $gradeIds = SchoolClass::where('grade', $project->grade)->pluck('id')->map(fn ($id): int => (int) $id);
                $classIds = $classIds->merge($gradeIds);
            }
        } elseif (! $project) {
            $coordProjects = KurnasCocurricularProject::where('coordinator_teacher_id', $teacherId)->get();
            foreach ($coordProjects as $cp) {
                if ($cp->school_class_id) {
                    $classIds->push((int) $cp->school_class_id);
                } elseif ($cp->grade) {
                    $gradeIds = SchoolClass::where('grade', $cp->grade)->pluck('id')->map(fn ($id): int => (int) $id);
                    $classIds = $classIds->merge($gradeIds);
                }
            }
        }

        return $classIds->filter()->unique()->values();
    }

    /**
     * Hak akses pengisian dan pengelolaan nilai Kokurikuler (Wali Kelas kelas bersangkutan / Koordinator Kelompok).
     * Admin & Wakasek Kurikulum hanya mengatur Tema, Kegiatan & Kelompok (kecuali merangkap Wali Kelas/Koordinator).
     */
    protected function canAssessCocurricular(?User $user = null, ?KurnasCocurricularProject $project = null, ?int $classId = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u || $this->isStudentOrParent($u)) {
            return false;
        }

        $assessableClassIds = $this->cocurricularAssessableClassIds($u, $project);
        if ($assessableClassIds->isEmpty()) {
            return false;
        }

        if ($classId !== null && $classId > 0) {
            if (! $assessableClassIds->contains((int) $classId)) {
                return false;
            }
        }

        if ($project !== null) {
            if ($project->school_class_id) {
                return $assessableClassIds->contains((int) $project->school_class_id)
                    || (int) ($project->coordinator_teacher_id ?? 0) === (int) ($u->teacher?->id ?? 0);
            }

            if ($project->grade) {
                $targetClassIds = $classId !== null && $classId > 0
                    ? collect([(int) $classId])
                    : $assessableClassIds;

                return SchoolClass::whereIn('id', $targetClassIds)
                    ->where('grade', $project->grade)
                    ->exists();
            }
        }

        return true;
    }

    /**
     * Ambil daftar ekstrakurikuler di mana user terikat sebagai guru pembina resmi.
     *
     * @return Collection<int, Extracurricular>
     */
    protected function coachedExtracurriculars(?User $user): Collection
    {
        if (! $user || ! $user->teacher) {
            return collect();
        }

        $teacherId = $user->teacher->id;

        return Extracurricular::where('teacher_id', $teacherId)
            ->orWhereHas('teachers', function ($q) use ($teacherId): void {
                $q->where('teachers.id', $teacherId);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Cek apakah user adalah guru pembina resmi dari ekstrakurikuler tertentu.
     */
    protected function isAssignedCoachForExtra(?User $user, Extracurricular $extra): bool
    {
        if (! $user || ! $user->teacher) {
            return false;
        }

        $extra->loadMissing('teachers');
        $teacherId = $user->teacher->id;

        return ((int) $extra->teacher_id === (int) $teacherId) || $extra->teachers->contains('id', $teacherId);
    }

    /**
     * Cek apakah user adalah pembina ekstrakurikuler aktif.
     */
    protected function isExtracurricularCoordinator(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u || ! $u->teacher) {
            return false;
        }

        return (bool) $u->teacher->ledExtracurriculars()->exists()
            || (bool) $u->teacher->extracurriculars()->exists();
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

        $isStudentOwner = $user->student && $user->student->id === $student->id;
        $isParentOwner = $user->parentProfile && $user->parentProfile->student_id === $student->id;

        if ($isStudentOwner || $isParentOwner) {
            return (bool) $this->getActiveSetting()->is_published_to_students;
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
        $totalUsers = User::where('is_active', true)->count();
        $totalTeachers = Teacher::where('is_active', true)->count();
        $totalClasses = SchoolClass::count();
        $totalStudents = Student::where('is_active', true)->count();
        $totalSubjects = Subject::count();
        $totalCourseClasses = CourseClass::count();
        $totalExtracurriculars = Extracurricular::where('is_active', true)->count();
        $totalSubjectGroups = KurnasSubjectGroup::count();
        $cocurricularProjects = KurnasCocurricularProject::where('academic_year_id', $setting->academic_year_id)
            ->where('semester', $setting->semester)
            ->get();
        $totalCocurricularProjects = $cocurricularProjects->count();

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

        $adminUsersCount = User::where('is_active', true)
            ->where(function ($q): void {
                $q->whereIn('role', ['super_admin', 'admin', 'wakasek_kurikulum', 'kepala_sekolah', 'operator'])
                    ->orWhereJsonContains('roles', 'admin');
            })->count();
        $teachersWithTitleOrNip = Teacher::where('is_active', true)
            ->where(function ($q): void {
                $q->whereNotNull('nip')->where('nip', '!=', '')
                    ->orWhereNotNull('title_suffix')->where('title_suffix', '!=', '');
            })->count();
        $studentsWithComplement = Student::where('is_active', true)
            ->whereNotNull('father_name')
            ->where('father_name', '!=', '')
            ->whereNotNull('birth_date')
            ->count();

        $teacherTitleProgress = $totalTeachers > 0 ? (int) round(($teachersWithTitleOrNip / $totalTeachers) * 100) : 0;
        $studentComplementProgress = $totalStudents > 0 ? (int) round(($studentsWithComplement / $totalStudents) * 100) : 0;
        $mappingProgress = $totalSubjects > 0 ? (int) min(100, round(($totalSubjectGroups / $totalSubjects) * 100)) : ($totalSubjectGroups > 0 ? 100 : 0);
        $activeThemesCount = collect($setting->resolvedCocurricularThemes())->where('active', true)->count();
        $dplProjectsCount = $cocurricularProjects->filter(fn ($p): bool => ! empty($p->target_dimensions))->count();
        $classAssignedProjectsCount = $cocurricularProjects->filter(fn ($p): bool => ! empty($p->school_class_id) || ! empty($p->group_name))->count();
        $cocurricularScoredCount = KurnasCocurricularScore::whereIn('project_id', $cocurricularProjects->pluck('id'))
            ->distinct('project_id')
            ->count('project_id');
        $pemdaLogoDone = ! empty($setting->pemda_logo) || ! empty($setting->provincial_logo) || file_exists(public_path('images/logo-jabar.png'));
        $schoolLogoDone = ! empty($setting->school_logo) || $schoolIdentity->has_logo || file_exists(public_path('images/logo-sma1.png'));
        $kopSekolahDone = ! empty($setting->kop_image) || $schoolIdentity->has_header_image || (! empty($schoolIdentity->name) && ! empty($schoolIdentity->address));
        $finalizationDone = $scoredCoursesCount > 0 && $completedHomeroomsCount > 0;
        $finalizationProgress = (int) round(($scoredPercentage + ($totalClasses > 0 ? ($completedHomeroomsCount / $totalClasses) * 100 : 0)) / 2);

        // Status Kerja Administrator 20 Langkah (1:1 e-Rapor SMA Versi 2025.1, berbasis Master Data SIS-SMA1LE)
        $adminWorkflowSteps = [
            [
                'no' => 1,
                'title' => 'Integrasi Master Data Sekolah & Kurikulum',
                'done' => ! empty($schoolIdentity->name) && ! empty($schoolIdentity->npsn),
                'progress' => (! empty($schoolIdentity->name) && ! empty($schoolIdentity->npsn)) ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'sekolah']),
            ],
            [
                'no' => 2,
                'title' => 'Sinkron Data Siswa, Rombel & Pembelajaran',
                'done' => $totalStudents > 0 && $totalClasses > 0 && $totalCourseClasses > 0,
                'progress' => ($totalStudents > 0 && $totalCourseClasses > 0) ? 100 : ($totalClasses > 0 ? 50 : 0),
                'route' => route('rapor_kurnas.references', ['tab' => 'pembelajaran']),
            ],
            [
                'no' => 3,
                'title' => 'Pengelolaan Data Administrator Kurikulum',
                'done' => $adminUsersCount > 0,
                'progress' => $adminUsersCount > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.users', ['role' => 'admin']),
            ],
            [
                'no' => 4,
                'title' => 'Update Data User Guru, Walas & Siswa',
                'done' => $totalUsers > 0,
                'progress' => $totalUsers > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.users'),
            ],
            [
                'no' => 5,
                'title' => 'Update Data Kepala Sekolah',
                'done' => ! empty($schoolIdentity->headmaster_name) || ! empty($setting->headmaster_name),
                'progress' => (! empty($schoolIdentity->headmaster_name) || ! empty($setting->headmaster_name)) ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'sekolah']),
            ],
            [
                'no' => 6,
                'title' => 'Update Data Gelar & NIP Guru',
                'done' => $teachersWithTitleOrNip > 0,
                'progress' => $teacherTitleProgress,
                'route' => route('rapor_kurnas.references', ['tab' => 'guru']),
            ],
            [
                'no' => 7,
                'title' => 'Update Data Kelengkapan Siswa (Pelengkap Rapor)',
                'done' => $studentsWithComplement > 0,
                'progress' => $studentComplementProgress,
                'route' => route('rapor_kurnas.references', ['tab' => 'siswa']),
            ],
            [
                'no' => 8,
                'title' => 'Data Kelompok & Mapping Mapel Rapor',
                'done' => $totalSubjectGroups > 0,
                'progress' => $mappingProgress,
                'route' => route('rapor_kurnas.references', ['tab' => 'mapping']),
            ],
            [
                'no' => 9,
                'title' => 'Update Data Tanggal Rapor & Titimangsa',
                'done' => ! empty($setting->report_date) && ! empty($setting->report_place),
                'progress' => (! empty($setting->report_date) && ! empty($setting->report_place)) ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'titimangsa']),
            ],
            [
                'no' => 10,
                'title' => 'Update Data Logo Pemda',
                'done' => $pemdaLogoDone,
                'progress' => $pemdaLogoDone ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'logottd']),
            ],
            [
                'no' => 11,
                'title' => 'Update Data Logo Sekolah',
                'done' => $schoolLogoDone,
                'progress' => $schoolLogoDone ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'logottd']),
            ],
            [
                'no' => 12,
                'title' => 'Update Data Kop Sekolah & TTD KS / Walas',
                'done' => $kopSekolahDone,
                'progress' => $kopSekolahDone ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'logottd']),
            ],
            [
                'no' => 13,
                'title' => 'Update Data Tema Kokurikuler',
                'done' => $activeThemesCount > 0,
                'progress' => $activeThemesCount > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.cocurricular', ['tab' => 'tema']),
            ],
            [
                'no' => 14,
                'title' => 'Update Data Kegiatan Kokurikuler',
                'done' => $totalCocurricularProjects > 0,
                'progress' => $totalCocurricularProjects > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.cocurricular', ['tab' => 'kegiatan']),
            ],
            [
                'no' => 15,
                'title' => 'Update Data DPL Kegiatan Kokurikuler (8 Dimensi)',
                'done' => $dplProjectsCount > 0,
                'progress' => $totalCocurricularProjects > 0 ? (int) round(($dplProjectsCount / $totalCocurricularProjects) * 100) : 0,
                'route' => route('rapor_kurnas.cocurricular', ['tab' => 'kegiatan']),
            ],
            [
                'no' => 16,
                'title' => 'Update Data Kelompok Kokurikuler & Rombel Wali',
                'done' => $assignedHomeroomClasses > 0,
                'progress' => $totalClasses > 0 ? (int) round(($assignedHomeroomClasses / $totalClasses) * 100) : 0,
                'route' => route('rapor_kurnas.cocurricular', ['tab' => 'kelompok']),
            ],
            [
                'no' => 17,
                'title' => 'Penilaian Anggota Kelompok Kokurikuler',
                'done' => $cocurricularScoredCount > 0,
                'progress' => $totalCocurricularProjects > 0 ? (int) round(($cocurricularScoredCount / $totalCocurricularProjects) * 100) : 0,
                'route' => route('rapor_kurnas.cocurricular'),
            ],
            [
                'no' => 18,
                'title' => 'Pemetaan Kegiatan Per Kelompok Kokurikuler',
                'done' => $classAssignedProjectsCount > 0 || $totalCocurricularProjects > 0,
                'progress' => $totalCocurricularProjects > 0 ? (int) round((max(1, $classAssignedProjectsCount) / max(1, $totalCocurricularProjects)) * 100) : 0,
                'route' => route('rapor_kurnas.cocurricular', ['tab' => 'kelompok']),
            ],
            [
                'no' => 19,
                'title' => 'Finalisasi Status Penilaian & Cetak Nilai Rapor',
                'done' => $finalizationDone,
                'progress' => $finalizationProgress,
                'route' => route('rapor_kurnas.monitoring'),
            ],
            [
                'no' => 20,
                'title' => 'Backup & Sinkron Data e-Rapor SMA',
                'done' => $totalStudents > 0 && $totalCourseClasses > 0,
                'progress' => ($totalStudents > 0 && $totalCourseClasses > 0) ? 100 : 0,
                'route' => route('rapor_kurnas.backup_restore'),
            ],
        ];
        $adminWorkflowCompleted = collect($adminWorkflowSteps)->where('done', true)->count();
        $adminWorkflowPercentage = round((collect($adminWorkflowSteps)->sum('progress')) / count($adminWorkflowSteps), 2);

        // Kelas yang diampu jika user adalah guru
        $myCourseClasses = collect();
        $myHomeroomClass = null;
        $myScoredCount = 0;
        $myTotalCourses = 0;
        $myScoredPercentage = 0;
        $myTpCount = 0;
        $myExtraCount = 0;
        $myExtraMembersCount = 0;
        $myHomeroomFilledCount = 0;
        $myHomeroomStudentsCount = 0;
        $myCocurricularScoredStudents = 0;
        $myCocurricularProjectsCount = 0;
        $coachesExtracurricular = false;
        $canManageCocurricularSetup = $this->canManageCocurricularSetup($user);
        $isCocurricularCoordinator = $this->isCocurricularCoordinator($user);
        $canAssessCocurricular = $this->canAssessCocurricular($user);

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

                $mySubjectIds = $myCourseClasses->pluck('subject_id')->unique();
                $myTpCount = KurnasLearningGoal::whereIn('subject_id', $mySubjectIds)
                    ->where('semester', $setting->semester)
                    ->count();
            }

            $myCoachedExtras = $this->coachedExtracurriculars($user);
            $myExtraCount = $myCoachedExtras->count();
            $coachesExtracurricular = $myExtraCount > 0;
            if ($coachesExtracurricular) {
                $myExtraMembersCount = $myCoachedExtras->sum(fn ($ex): int => $ex->students()->where('is_active', true)->count());
            }

            $myHomeroomClass = SchoolClass::where('homeroom_teacher_id', $user->teacher->id)->first();
            if ($myHomeroomClass) {
                $myHomeroomStudentsCount = Student::where('class_id', $myHomeroomClass->id)->where('is_active', true)->count();
                $myHomeroomFilledCount = KurnasHomeroomRecord::where('school_class_id', $myHomeroomClass->id)
                    ->where('semester', $setting->semester)
                    ->whereNotNull('note')
                    ->count();
            }

            $assessableClassIds = $this->cocurricularAssessableClassIds($user);
            if ($assessableClassIds->isNotEmpty()) {
                $assessableGrades = SchoolClass::whereIn('id', $assessableClassIds)->pluck('grade')->unique()->values();
                $myKokuProjects = KurnasCocurricularProject::where('semester', $setting->semester)
                    ->where(function ($q) use ($assessableClassIds, $assessableGrades, $user): void {
                        $q->whereIn('school_class_id', $assessableClassIds)
                            ->orWhere(function ($sq) use ($assessableGrades): void {
                                $sq->whereNull('school_class_id')->whereIn('grade', $assessableGrades);
                            })
                            ->orWhere('coordinator_teacher_id', $user->teacher->id);
                    })
                    ->get();
                $myCocurricularProjectsCount = $myKokuProjects->count();
                if ($myCocurricularProjectsCount > 0) {
                    $myCocurricularScoredStudents = KurnasCocurricularScore::whereIn('project_id', $myKokuProjects->pluck('id'))
                        ->whereHas('student', fn ($q) => $q->whereIn('class_id', $assessableClassIds))
                        ->distinct('student_id')
                        ->count('student_id');
                }
            }
        }

        $teacherWorkflowSteps = [
            [
                'no' => 1,
                'title' => 'Input Tujuan Pembelajaran (TP)',
                'done' => $myTpCount > 0,
                'progress' => $myTpCount > 0 ? 100 : 0,
                'route' => route('rapor_kurnas.learning_goals'),
                'visible' => ! $isCounselor && ($myTotalCourses > 0 || ($user && $user->isTeacher())),
            ],
            [
                'no' => 2,
                'title' => 'Input Nilai & Deskripsi Mata Pelajaran',
                'done' => $myTotalCourses > 0 && $myScoredCount >= $myTotalCourses,
                'progress' => (int) round($myScoredPercentage),
                'route' => route('rapor_kurnas.scores'),
                'visible' => ! $isCounselor && ($myTotalCourses > 0 || ($user && $user->isTeacher())),
            ],
            [
                'no' => 3,
                'title' => 'Input Nilai & Deskripsi Kokurikuler (Wali Kelas)',
                'done' => $myCocurricularScoredStudents > 0,
                'progress' => ($myHomeroomStudentsCount > 0 && $myCocurricularScoredStudents > 0) ? min(100, (int) round(($myCocurricularScoredStudents / $myHomeroomStudentsCount) * 100)) : 0,
                'route' => route('rapor_kurnas.cocurricular'),
                'visible' => $canAssessCocurricular,
            ],
            [
                'no' => 4,
                'title' => 'Update Data Kelengkapan Siswa Binaan',
                'done' => $myHomeroomStudentsCount > 0 && Student::where('class_id', $myHomeroomClass?->id)->where('is_active', true)->whereNotNull('birth_date')->exists(),
                'progress' => ($myHomeroomStudentsCount > 0 && Student::where('class_id', $myHomeroomClass?->id)->where('is_active', true)->whereNotNull('birth_date')->exists()) ? 100 : 0,
                'route' => route('rapor_kurnas.references', ['tab' => 'siswa']),
                'visible' => $isHomeroom,
            ],
            [
                'no' => 5,
                'title' => 'Input Nilai Ekstrakurikuler (Pembina Ekskul)',
                'done' => $coachesExtracurricular && KurnasExtracurricularScore::whereIn('extracurricular_id', $this->coachedExtracurriculars($user)->pluck('id'))->where('semester', $setting->semester)->exists(),
                'progress' => ($coachesExtracurricular && KurnasExtracurricularScore::whereIn('extracurricular_id', $this->coachedExtracurriculars($user)->pluck('id'))->where('semester', $setting->semester)->exists()) ? 100 : 0,
                'route' => route('rapor_kurnas.extracurriculars'),
                'visible' => $coachesExtracurricular,
            ],
            [
                'no' => 6,
                'title' => 'Input Rekap Kehadiran & Catatan Wali Kelas',
                'done' => $myHomeroomStudentsCount > 0 && $myHomeroomFilledCount >= $myHomeroomStudentsCount,
                'progress' => $myHomeroomStudentsCount > 0 ? (int) round(($myHomeroomFilledCount / $myHomeroomStudentsCount) * 100) : 0,
                'route' => route('rapor_kurnas.homeroom'),
                'visible' => $isHomeroom,
            ],
            [
                'no' => 7,
                'title' => 'Cetak Leger, Pelengkap & Nilai Rapor',
                'done' => $myHomeroomStudentsCount > 0 && $myHomeroomFilledCount > 0,
                'progress' => $myHomeroomStudentsCount > 0 ? (int) round(($myHomeroomFilledCount / $myHomeroomStudentsCount) * 100) : 0,
                'route' => route('rapor_kurnas.print_hub'),
                'visible' => $isHomeroom,
            ],
        ];
        $teacherWorkflowSteps = array_values(array_filter($teacherWorkflowSteps, fn (array $item): bool => $item['visible']));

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
            'totalUsers',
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
            'myExtraCount',
            'myExtraMembersCount',
            'myCocurricularProjectsCount',
            'myCocurricularScoredStudents',
            'coachesExtracurricular',
            'canManageCocurricularSetup',
            'isCocurricularCoordinator',
            'canAssessCocurricular',
            'teacherWorkflowSteps',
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

        $selectedSubjectId = $request->query('subject_id');
        $selectedFase = $request->query('fase');
        $selectedGrade = $request->query('grade');
        $selectedSemester = $request->query('semester', $setting->semester);

        if (! $request->hasAny(['subject_id', 'fase', 'grade'])) {
            $firstWithGoal = KurnasLearningGoal::where('semester', $selectedSemester)
                ->orderBy('subject_id')
                ->first();
            $selectedSubjectId = $firstWithGoal?->subject_id ?? $subjects->first()?->id;
            $selectedFase = $firstWithGoal?->fase ?? 'E';
            $selectedGrade = $firstWithGoal?->grade ?? 'X';
        } else {
            $selectedSubjectId = $selectedSubjectId ?: $subjects->first()?->id;
            $selectedFase = $selectedFase ?: 'E';
            $selectedGrade = $selectedGrade ?: 'X';
        }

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
        $tpDistribution = KurnasLearningGoal::with('subject')
            ->where('semester', $selectedSemester)
            ->get()
            ->groupBy(fn (KurnasLearningGoal $g): string => $g->subject_id.'|'.$g->fase.'|'.$g->grade)
            ->map(function ($rows) {
                $first = $rows->first();

                return [
                    'subject_id' => $first->subject_id,
                    'subject_name' => $first->subject?->name ?? 'Mapel',
                    'fase' => $first->fase,
                    'grade' => $first->grade,
                    'count' => $rows->count(),
                ];
            })
            ->values();

        return view('rapor_kurnas.learning_goals.index', compact(
            'setting',
            'subjects',
            'selectedSubjectId',
            'selectedFase',
            'selectedGrade',
            'selectedSemester',
            'learningGoals',
            'tpDistribution',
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
     * Simpan banyak Tujuan Pembelajaran (TP) sekaligus dalam 1 formulir (gaya e-Rapor SMA).
     */
    public function storeLearningGoalBatch(Request $request): RedirectResponse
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
            'goals' => 'required|array|min:1',
            'goals.*.code' => 'nullable|string|max:20',
            'goals.*.description' => 'nullable|string|max:1000',
        ]);

        if (! $this->isCurriculumAdmin($user) && $user && $user->teacher) {
            $taught = CourseClass::where('teacher_id', $user->teacher->id)->where('subject_id', $validated['subject_id'])->exists();
            if (! $taught) {
                return back()->with('error', 'Anda hanya dapat menambahkan Tujuan Pembelajaran untuk mata pelajaran yang Anda ampu.');
            }
        }

        $created = 0;
        foreach ($validated['goals'] as $idx => $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $code = strtoupper(trim((string) ($item['code'] ?? '')));
            if ($code === '') {
                $code = 'TP.'.($idx + 1);
            }
            KurnasLearningGoal::updateOrCreate(
                [
                    'subject_id' => $validated['subject_id'],
                    'fase' => $validated['fase'],
                    'grade' => $validated['grade'],
                    'semester' => $validated['semester'],
                    'code' => $code,
                ],
                [
                    'teacher_id' => $user?->teacher?->id,
                    'description' => lcfirst($desc),
                    'is_active' => true,
                ]
            );
            $created++;
        }

        if ($created === 0) {
            return back()->with('error', 'Isi minimal satu deskripsi Tujuan Pembelajaran sebelum menyimpan.');
        }

        return back()->with('success', "Berhasil menyimpan {$created} Tujuan Pembelajaran (TP).");
    }

    /**
     * Unduh Template Excel (.xlsx) Tujuan Pembelajaran (TP) standar e-Rapor SMA.
     */
    public function exportLearningGoalTemplate(Request $request, KurnasScoreExcelService $excel): StreamedResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403);
        }

        $setting = $this->getActiveSetting();
        $subjectId = (int) ($request->query('subject_id') ?: Subject::orderBy('id')->value('id'));
        $subject = Subject::findOrFail($subjectId);
        $fase = (string) $request->query('fase', 'E');
        $grade = (string) $request->query('grade', 'X');
        $semester = (string) $request->query('semester', $setting->semester);

        $existingGoals = KurnasLearningGoal::where('subject_id', $subject->id)
            ->where('fase', $fase)
            ->where('grade', $grade)
            ->where('semester', $semester)
            ->orderBy('code')
            ->get();

        $binary = $excel->generateLearningGoalTemplateXlsx($subject, $fase, $grade, $semester, $existingGoals);
        $slug = Str::slug($subject->name, '_');

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, "Template_TP_{$slug}_{$grade}_Smt{$semester}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Impor Tujuan Pembelajaran (TP) dari file Excel/CSV.
     */
    public function importLearningGoals(Request $request, KurnasScoreExcelService $excel): RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            abort(403);
        }

        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'fase' => 'required|in:E,F',
            'grade' => 'required|string|max:10',
            'semester' => 'required|string|max:10',
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ]);

        if (! $this->isCurriculumAdmin($user) && $user && $user->teacher) {
            $taught = CourseClass::where('teacher_id', $user->teacher->id)->where('subject_id', $validated['subject_id'])->exists();
            if (! $taught) {
                abort(403, 'Anda hanya dapat mengimpor TP untuk mata pelajaran yang Anda ampu.');
            }
        }

        $result = $excel->importLearningGoalsFromFile(
            $request->file('excel_file'),
            (int) $validated['subject_id'],
            $user?->teacher?->id,
            $validated['fase'],
            $validated['grade'],
            $validated['semester']
        );

        return back()->with('success', "Impor TP selesai: {$result['imported']} dibuat baru, {$result['updated']} diperbarui.");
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

        $teachers = Teacher::where('is_active', true)->orderBy('id')->get();
        if ($teachers->isEmpty()) {
            $teachers = Teacher::orderBy('id')->get();
        }

        if ($schoolClasses->isEmpty() || $subjects->isEmpty() || $teachers->isEmpty()) {
            return 0;
        }

        $existingCourses = CourseClass::with(['schoolClass', 'teacher', 'subject'])
            ->where('academic_year_id', $academicYearId)
            ->get();

        $existingByKey = [];
        $sameGradeTeacherBySubject = [];
        $globalTeacherBySubject = [];
        $hasExistingMasterCourses = $existingCourses->where('is_active', true)->isNotEmpty();

        foreach ($existingCourses as $cc) {
            $existingByKey[$cc->class_id.'|'.$cc->subject_id] = true;
            if (! $cc->teacher_id || ! $cc->is_active) {
                continue;
            }
            $gradeKey = strtoupper(trim((string) ($cc->schoolClass?->grade ?? ''))).'|'.$cc->subject_id;
            $isSpecMatch = self::teacherMatchesSubject($cc->teacher, $cc->subject);

            if (! isset($sameGradeTeacherBySubject[$gradeKey]) || $isSpecMatch) {
                $sameGradeTeacherBySubject[$gradeKey] = $cc->teacher_id;
            }
            if (! isset($globalTeacherBySubject[$cc->subject_id]) || $isSpecMatch) {
                $globalTeacherBySubject[$cc->subject_id] = $cc->teacher_id;
            }
        }

        $created = 0;

        foreach ($schoolClasses as $class) {
            $classGrade = strtoupper(trim((string) ($class->grade ?? '')));

            foreach ($subjects as $idx => $subject) {
                if (! self::subjectMatchesClassGrade($subject, $classGrade)) {
                    continue;
                }

                if (isset($existingByKey[$class->id.'|'.$subject->id])) {
                    continue;
                }

                $matchedTeacher = self::matchTeacherForSubject($teachers, $subject);
                $gradeSubjectKey = $classGrade.'|'.$subject->id;

                $teacherId = $sameGradeTeacherBySubject[$gradeSubjectKey]
                    ?? $matchedTeacher?->id
                    ?? $globalTeacherBySubject[$subject->id]
                    ?? null;

                // Hanya pakai distribusi merata (fallback) jika DB rombel mapel masih kosong sama sekali (instalasi baru/test).
                if (! $teacherId && ! $hasExistingMasterCourses) {
                    $teacherId = $teachers[$idx % $teachers->count()]->id;
                }

                if (! $teacherId) {
                    continue;
                }

                $courseClass = CourseClass::firstOrCreate(
                    [
                        'subject_id' => $subject->id,
                        'class_id' => $class->id,
                        'academic_year_id' => $academicYearId,
                    ],
                    [
                        'teacher_id' => $teacherId,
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
                    $existingByKey[$class->id.'|'.$subject->id] = true;
                }
            }
        }

        return $created;
    }

    protected static function subjectMatchesClassGrade(Subject $subject, string $classGrade): bool
    {
        $cg = strtoupper(trim($classGrade));
        if ($cg === '') {
            return true;
        }

        $subNorm = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', strtolower((string) $subject->name))) ?? '');
        if ($subNorm === 'informatika' || str_contains($subNorm, 'terintegrasi')) {
            return $cg === 'X';
        }
        if ($subNorm === 'informatika tingkat lanjut') {
            return in_array($cg, ['XI', 'XII'], true);
        }

        $subGrade = strtolower(trim((string) ($subject->grade ?? '')));
        if ($subGrade !== '' && (str_contains($subGrade, 'fase e') || (str_contains($subGrade, 'kelas x') && ! str_contains($subGrade, 'xi')))) {
            return $cg === 'X';
        }

        return true;
    }

    protected static function teacherMatchesSubject(?Teacher $teacher, ?Subject $subject): bool
    {
        if (! $teacher || ! $subject) {
            return false;
        }

        $specRaw = (string) ($teacher->teaching_subject ?? $teacher->specialization ?? $teacher->subject ?? '');
        $specNorm = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', strtolower($specRaw))) ?? '');
        $subNorm = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', strtolower((string) $subject->name))) ?? '');

        if ($specNorm === '' || $subNorm === '') {
            return false;
        }

        if ($specNorm === $subNorm) {
            return true;
        }

        if ($subNorm === 'informatika tingkat lanjut' && $specNorm === 'informatika') {
            return true;
        }

        $specAdvanced = str_contains($specNorm, 'tingkat lanjut');
        $subAdvanced = str_contains($subNorm, 'tingkat lanjut');
        if ($specAdvanced !== $subAdvanced) {
            return false;
        }

        return str_contains($subNorm, $specNorm) || str_contains($specNorm, $subNorm);
    }

    protected static function matchTeacherForSubject(Collection $teachers, Subject $subject): ?Teacher
    {
        foreach ($teachers as $teacher) {
            if (self::teacherMatchesSubject($teacher, $subject)) {
                return $teacher;
            }
        }

        $subName = strtolower((string) $subject->name);

        return $teachers->first(function (Teacher $t) use ($subName): bool {
            $tName = strtolower((string) ($t->name ?? ''));

            return $tName !== '' && str_contains($tName, $subName);
        });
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

        if (CourseClass::where('academic_year_id', $setting->academic_year_id)->where('is_active', true)->exists()) {
            $courseClassesQuery->where('academic_year_id', $setting->academic_year_id);
        }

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

                $learningGoalsQuery = KurnasLearningGoal::where('subject_id', $selectedCourse->subject_id)
                    ->where('fase', $fase)
                    ->where('semester', $setting->semester);

                if (KurnasLearningGoal::where('subject_id', $selectedCourse->subject_id)
                    ->where('fase', $fase)
                    ->where('grade', $grade)
                    ->where('semester', $setting->semester)
                    ->exists()) {
                    $learningGoalsQuery->where('grade', $grade);
                }

                $learningGoals = $learningGoalsQuery->orderBy('code')->get();

                $existingScores = KurnasCourseScore::where('course_class_id', $selectedCourse->id)
                    ->where('semester', $setting->semester)
                    ->get()
                    ->keyBy('student_id');

                if ($learningGoals->isNotEmpty()) {
                    foreach ($existingScores as $scoreRow) {
                        $optIds = array_filter(array_map('intval', (array) ($scoreRow->optimal_tp_ids ?? [])));
                        $impIds = array_filter(array_map('intval', (array) ($scoreRow->improvement_tp_ids ?? [])));

                        if (empty($optIds) && empty($impIds) && filled($scoreRow->full_description)) {
                            $fullLower = strtolower((string) $scoreRow->full_description);
                            $optText = strtolower((string) ($scoreRow->optimal_description ?? ''));
                            $impText = strtolower((string) ($scoreRow->improvement_description ?? ''));

                            if ($optText === '' && $impText === '') {
                                if (preg_match('/(?:mencapai\s+kompetensi(?:\s+dengan\s+sangat\s+baik)?\s+dalam\s+hal|menunjukkan\s+penguasaan\s+yang\s+baik\s+dalam)\s+(.+?)(?=(?:\.\s*perlu\s+(?:peningkatan|bimbingan|pendampingan|penguatan)|$))/is', $fullLower, $m)) {
                                    $optText = trim($m[1]);
                                }
                                if (preg_match('/perlu\s+(?:peningkatan|bimbingan|pendampingan|penguatan)\s+(?:dalam\s+(?:hal\s+)?)?(.+)$/is', $fullLower, $m)) {
                                    $impText = trim($m[1]);
                                }
                            }

                            foreach ($learningGoals as $goalItem) {
                                $goalLower = strtolower(trim((string) $goalItem->description));
                                if ($goalLower === '') {
                                    continue;
                                }
                                if ($impText !== '' && str_contains($impText, $goalLower)) {
                                    $impIds[] = (int) $goalItem->id;
                                } elseif ($optText !== '' && str_contains($optText, $goalLower)) {
                                    $optIds[] = (int) $goalItem->id;
                                }
                            }

                            if (! empty($optIds) || ! empty($impIds)) {
                                $scoreRow->optimal_tp_ids = array_values(array_unique($optIds));
                                $scoreRow->improvement_tp_ids = array_values(array_unique($impIds));
                            }
                        }
                    }
                }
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

                if ($score === null) {
                    continue;
                }

                $optimalIds = array_values(array_unique(array_map('intval', $item['optimal_tp'] ?? [])));
                $improvementIds = array_values(array_diff(
                    array_unique(array_map('intval', $item['improvement_tp'] ?? [])),
                    $optimalIds
                ));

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
                        'score' => $score,
                        'optimal_tp_ids' => $optimalIds,
                        'improvement_tp_ids' => $improvementIds,
                        'optimal_description' => $autoOptimalDesc,
                        'improvement_description' => $autoImprovementDesc,
                        'full_description' => $fullDescription,
                    ]
                );
            }
        });

        AuditLog::log('KURNAS_COURSE_SCORES_SAVED', 'CourseClass', $courseClass->id, null, [
            'subject' => $courseClass->subject?->name,
            'class' => $courseClass->schoolClass?->name,
            'semester' => $setting->semester,
            'students_count' => count($validated['scores'] ?? []),
        ]);

        return back()->with('success', 'Nilai akhir rapor dan deskripsi capaian kompetensi berhasil disimpan.');
    }

    /**
     * Cek Nilai & Deskripsi Rapor Tersimpan (setara menu Nilai Tersimpan e-Rapor SMA v2025.1).
     */
    public function savedScores(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $this->isCurriculumAdmin($user);

        $query = CourseClass::with(['subject', 'schoolClass', 'teacher'])
            ->where('academic_year_id', $setting->academic_year_id);

        if (! $isCurriculum && $user && $user->teacher) {
            $query->where('teacher_id', $user->teacher->id);
        }

        $courseClasses = $query->orderBy('subject_id')->orderBy('class_id')->get();
        $selectedCourseClassId = $request->query('course_class_id', $courseClasses->first()?->id);
        $selectedCourseClass = $selectedCourseClassId ? $courseClasses->firstWhere('id', (int) $selectedCourseClassId) : null;

        $savedScores = collect();
        if ($selectedCourseClass) {
            $savedScores = KurnasCourseScore::with('student')
                ->where('course_class_id', $selectedCourseClass->id)
                ->where('semester', $setting->semester)
                ->orderBy('student_id')
                ->get();
        }

        $activeTab = $request->query('tab', 'scores');

        return view('rapor_kurnas.scores.saved', compact(
            'setting',
            'courseClasses',
            'selectedCourseClassId',
            'selectedCourseClass',
            'savedScores',
            'activeTab',
            'isCurriculum'
        ));
    }

    /**
     * Hapus entri Nilai & Deskripsi Rapor siswa tertentu (Hapus Nilai Tersimpan e-Rapor SMA).
     */
    public function destroyCourseScore(KurnasCourseScore $score): RedirectResponse
    {
        $user = Auth::user();
        $score->loadMissing('courseClass');
        $setting = $this->getActiveSetting();

        if (! $this->isCurriculumAdmin($user) && $score->courseClass?->teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda tidak memiliki hak menghapus nilai mata pelajaran ini.');
        }

        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Periode input nilai sedang dikunci.');
        }

        $score->delete();

        return back()->with('success', 'Data nilai dan deskripsi rapor siswa berhasil dihapus.');
    }

    public function exportScoresTemplate(
        Request $request,
        CourseClass $courseClass,
        KurnasScoreExcelService $excelService
    ): StreamedResponse {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $courseClass->teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda hanya dapat mengunduh format nilai untuk kelas yang Anda ampu.');
        }

        $setting = $this->getActiveSetting();
        $courseClass->loadMissing(['subject', 'schoolClass', 'teacher', 'academicYear']);

        $students = Student::where('class_id', $courseClass->class_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $grade = $courseClass->schoolClass->grade ?? 'X';
        $fase = ($grade === 'X') ? 'E' : 'F';

        $learningGoals = KurnasLearningGoal::where('subject_id', $courseClass->subject_id)
            ->where('fase', $fase)
            ->where('semester', $setting->semester)
            ->orderBy('code')
            ->get();

        $existingScores = KurnasCourseScore::where('course_class_id', $courseClass->id)
            ->where('semester', $setting->semester)
            ->get()
            ->keyBy('student_id');

        $binary = $excelService->generateScoreTemplateXlsx(
            $courseClass,
            $setting,
            $students,
            $learningGoals,
            $existingScores
        );

        $subjectSlug = Str::slug($courseClass->subject->name ?? 'Mapel', '_');
        $classSlug = Str::slug($courseClass->schoolClass->name ?? 'Kelas', '_');
        $filename = "Format_Nilai_{$subjectSlug}_{$classSlug}.xlsx";

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function importScores(
        Request $request,
        CourseClass $courseClass,
        KurnasScoreExcelService $excelService
    ): RedirectResponse {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && $courseClass->teacher_id !== $user?->teacher?->id) {
            abort(403, 'Anda hanya dapat mengimpor nilai untuk kelas yang Anda ampu.');
        }

        $setting = $this->getActiveSetting();

        if ($setting->is_locked && ! $this->isCurriculumAdmin($user)) {
            return back()->with('error', 'Input nilai rapor sedang dikunci.');
        }

        $fileField = $request->hasFile('excel_file') ? 'excel_file' : 'csv_file';
        $validated = $request->validate([
            $fileField => [
                'required',
                'file',
                'extensions:xlsx,xls,csv,txt',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,application/msexcel,application/x-msexcel,application/zip,application/CDFV2,application/x-ole-storage,application/vnd.ms-office,text/html,text/xml,application/xml,text/csv,text/plain,application/csv,application/octet-stream',
                'max:5120',
            ],
            'auto_generate_description' => ['nullable', 'boolean'],
        ], [
            "{$fileField}.required" => 'Silakan pilih file Excel (.xlsx / .xls) nilai siswa terlebih dahulu.',
            "{$fileField}.mimetypes" => 'Format file tidak didukung. Unggah file Excel (.xlsx atau .xls).',
            "{$fileField}.extensions" => 'Ekstensi file harus berupa .xlsx atau .xls.',
            "{$fileField}.max" => 'Ukuran file Excel maksimal 5 MB.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file($fileField);
        $autoGenerateDescription = $request->has('auto_generate_description')
            ? $request->boolean('auto_generate_description')
            : true;

        try {
            $result = $excelService->importScoresFromFile(
                $file,
                $courseClass,
                $setting,
                $autoGenerateDescription
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $details = [];
        if ($result['updated_rapor'] > 0) {
            $details[] = "{$result['updated_rapor']} Nilai Rapor";
        }
        if ($result['auto_described'] > 0) {
            $details[] = "{$result['auto_described']} deskripsi otomatis dari TP";
        }

        $summarySuffix = ! empty($details) ? ' ('.implode(', ', $details).')' : '';
        $message = "Berhasil mengimpor {$result['imported']} data nilai siswa dari file Excel{$summarySuffix}.";
        if (! empty($result['warnings'])) {
            $message .= ' Catatan: '.implode(' ', $result['warnings']);
        }

        return back()->with('success', $message);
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
        $coachedExtras = $this->coachedExtracurriculars($user);

        // Hanya tampilkan ekskul yang dibina guru tersebut; kurikulum/admin melihat daftar untuk audit (read-only bila bukan pembina)
        if ($coachedExtras->isNotEmpty()) {
            $extracurriculars = $coachedExtras;
        } elseif ($isCurriculum) {
            $extracurriculars = Extracurricular::orderBy('name')->get();
        } else {
            $extracurriculars = collect();
        }

        $selectedExtraId = $request->query('extra_id', $extracurriculars->first()?->id);

        $selectedExtra = null;
        $students = collect();
        $existingScores = collect();
        $canGrade = false;

        if ($selectedExtraId) {
            $selectedExtra = Extracurricular::with(['students', 'teachers', 'teacher'])->find($selectedExtraId);
            if ($selectedExtra) {
                $isAssignedCoach = $this->isAssignedCoachForExtra($user, $selectedExtra);
                if (! $isAssignedCoach && ! $isCurriculum) {
                    abort(403, 'Penilaian ekstrakurikuler hanya dapat diakses oleh guru pembina ekstrakurikuler tersebut.');
                }

                $canGrade = $isAssignedCoach;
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
            'isCurriculum',
            'canGrade'
        ));
    }

    public function storeExtracurricularScores(Request $request): RedirectResponse
    {
        $setting = $this->getActiveSetting();
        $user = Auth::user();

        if ($this->isStudentOrParent($user)) {
            abort(403, 'Akses penilaian ekstrakurikuler terbatas untuk guru pembina ekstrakurikuler.');
        }

        $validated = $request->validate([
            'extracurricular_id' => 'required|exists:extracurriculars,id',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.predicate' => 'required|in:Sangat Baik,Baik,Cukup,Kurang',
            'scores.*.description' => 'nullable|string',
        ]);

        $extra = Extracurricular::with('teachers')->findOrFail($validated['extracurricular_id']);
        if (! $this->isAssignedCoachForExtra($user, $extra)) {
            abort(403, 'Penilaian ekstrakurikuler hanya dapat dilakukan oleh guru pembina ekstra tersebut.');
        }

        if ($setting->is_locked) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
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

        AuditLog::log('KURNAS_EXTRA_SCORES_SAVED', 'Extracurricular', $extra->id, null, [
            'extracurricular' => $extra->name,
            'semester' => $setting->semester,
            'students_count' => count($validated['scores'] ?? []),
        ]);

        return back()->with('success', 'Penilaian ekstrakurikuler berhasil disimpan.');
    }

    /**
     * 5. Kokurikuler 2025 (8 Dimensi Profil Lulusan PPA 2025 / Projek P5 - Khusus Wakasek Kurikulum & Admin)
     */
    public function cocurricular(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if ($this->isStudentOrParent($user)) {
            return redirect()->route('rapor_kurnas.my_report');
        }

        $canManageSetup = $this->canManageCocurricularSetup($user);
        $isHomeroom = $this->isHomeroomTeacher($user);
        $isCoordinator = $this->isCocurricularCoordinator($user);

        if (! $canManageSetup && ! $isHomeroom && ! $isCoordinator) {
            abort(403, 'Halaman Kokurikuler hanya dapat diakses oleh Admin/Wakasek Kurikulum (Tema & Kegiatan) serta Wali Kelas / Koordinator (Penilaian).');
        }

        $setting = $this->getActiveSetting();
        $isCurriculum = $canManageSetup;
        $assessableClassIds = $this->cocurricularAssessableClassIds($user);

        if ($canManageSetup) {
            $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();
            $defaultClassId = $assessableClassIds->first() ?? $classes->first()?->id;
        } else {
            $classes = SchoolClass::whereIn('id', $assessableClassIds)->orderBy('grade')->orderBy('name')->get();
            $defaultClassId = $classes->first()?->id;
        }

        $selectedClassId = $request->query('class_id', $defaultClassId);
        $selectedClass = $classes->firstWhere('id', (int) $selectedClassId) ?? $classes->first();
        $selectedClassId = $selectedClass?->id;

        if (! $canManageSetup && $request->filled('class_id') && (int) $request->query('class_id') !== (int) $selectedClassId) {
            abort(403, 'Anda hanya dapat menilai Kokurikuler pada kelas binaan Anda.');
        }

        $grade = $selectedClass->grade ?? 'X';
        $teacherId = $user?->teacher?->id;
        $projects = KurnasCocurricularProject::with(['coordinator', 'schoolClass'])
            ->where('grade', $grade)
            ->where('semester', $setting->semester)
            ->where(function ($q) use ($selectedClass, $teacherId, $canManageSetup): void {
                $q->whereNull('school_class_id');
                if ($selectedClass) {
                    $q->orWhere('school_class_id', $selectedClass->id);
                }
                if (! $canManageSetup && $teacherId) {
                    $q->orWhere('coordinator_teacher_id', $teacherId);
                } elseif ($canManageSetup) {
                    $q->orWhereNotNull('id');
                }
            })
            ->orderByDesc('id')
            ->get();

        $selectedProjectId = $request->query('project_id', $projects->first()?->id);
        $selectedProject = $selectedProjectId ? $projects->firstWhere('id', (int) $selectedProjectId) : null;
        if (! $selectedProject && $selectedProjectId && $canManageSetup) {
            $selectedProject = KurnasCocurricularProject::with(['coordinator', 'schoolClass'])->find($selectedProjectId);
        } elseif (! $selectedProject && $selectedProjectId && ! $canManageSetup) {
            $candidate = KurnasCocurricularProject::with(['coordinator', 'schoolClass'])->find($selectedProjectId);
            if ($candidate && $this->canAssessCocurricular($user, $candidate, $selectedClassId ? (int) $selectedClassId : null)) {
                $selectedProject = $candidate;
            } else {
                abort(403, 'Anda tidak memiliki hak akses ke kegiatan kokurikuler kelas lain.');
            }
        }

        $canAssess = $selectedProject && $selectedClass
            ? $this->canAssessCocurricular($user, $selectedProject, (int) $selectedClass->id)
            : false;

        $students = collect();
        $existingScores = collect();

        if ($selectedClass && $selectedProject) {
            $students = Student::where('class_id', $selectedClass->id)->where('is_active', true)->orderBy('name')->get();
            $existingScores = KurnasCocurricularScore::where('project_id', $selectedProject->id)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        $teachers = Teacher::where('is_active', true)->orderBy('name')->get();
        $graduateDimensions = KurnasCocurricularProject::GRADUATE_DIMENSIONS_2025;
        $cocurricularThemeRows = $setting->resolvedCocurricularThemes();
        $cocurricularThemes = collect($cocurricularThemeRows)
            ->where('active', true)
            ->pluck('name')
            ->values()
            ->all();
        if (empty($cocurricularThemes)) {
            $cocurricularThemes = KurnasCocurricularProject::COCURRICULAR_THEMES;
        }
        $predicateLabels = $setting->usesKokurikuler2025()
            ? KurnasCocurricularProject::COCURRICULAR_2025_PREDICATES
            : KurnasCocurricularProject::PREDICATE_LABELS;

        $allProjectsQuery = KurnasCocurricularProject::with(['coordinator', 'schoolClass'])
            ->where('semester', $setting->semester)
            ->orderBy('grade')
            ->orderBy('group_name');
        if (! $canManageSetup) {
            $allowedGrades = $classes->pluck('grade')->filter()->unique()->values();
            $allProjectsQuery->where(function ($q) use ($assessableClassIds, $allowedGrades, $teacherId): void {
                $q->whereIn('school_class_id', $assessableClassIds)
                    ->orWhere(function ($sq) use ($allowedGrades): void {
                        $sq->whereNull('school_class_id')->whereIn('grade', $allowedGrades);
                    });
                if ($teacherId) {
                    $q->orWhere('coordinator_teacher_id', $teacherId);
                }
            });
        }
        $allProjectsInSemester = $allProjectsQuery->get();

        $requestedTab = (string) $request->query('tab', '');
        if ($requestedTab !== '') {
            $defaultTab = $requestedTab;
        } elseif ($canAssess || $request->filled('project_id')) {
            $defaultTab = 'scores';
        } elseif ($canManageSetup) {
            $defaultTab = 'themes';
        } else {
            $defaultTab = 'scores';
        }

        return view('rapor_kurnas.cocurricular.index', compact(
            'setting',
            'isCurriculum',
            'canManageSetup',
            'canAssess',
            'defaultTab',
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
            'cocurricularThemeRows',
            'predicateLabels',
            'allProjectsInSemester'
        ));
    }

    /**
     * Simpan Daftar Tema Kokurikuler & Status Aktif/Tidak Aktif (e-Rapor SMA /tema_kokurikuler).
     */
    public function storeCocurricularThemes(Request $request): RedirectResponse
    {
        if (! $this->canManageCocurricularSetup()) {
            abort(403, 'Akses manajemen tema kokurikuler hanya untuk Wakasek Kurikulum dan Admin.');
        }

        $validated = $request->validate([
            'themes' => 'required|array',
            'themes.*.name' => 'nullable|string|max:150',
            'themes.*.active' => 'nullable|boolean',
        ]);

        $cleanThemes = [];
        foreach ($validated['themes'] as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name !== '') {
                $cleanThemes[] = [
                    'name' => $name,
                    'active' => (bool) ($row['active'] ?? false),
                ];
            }
        }

        $setting = $this->getActiveSetting();
        $setting->update(['cocurricular_themes' => $cleanThemes]);

        return back()->with('success', 'Daftar Tema Kegiatan Kokurikuler berhasil diperbarui.');
    }

    public function storeCocurricularProject(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->canManageCocurricularSetup($user)) {
            abort(403, 'Pengaturan Tema, Kegiatan dan Kelompok Kokurikuler hanya untuk Wakasek Kurikulum dan Admin.');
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
        if (! $this->canManageCocurricularSetup($user)) {
            abort(403, 'Pengaturan Tema, Kegiatan dan Kelompok Kokurikuler hanya untuk Wakasek Kurikulum dan Admin.');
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
        if (! $this->canManageCocurricularSetup($user)) {
            abort(403, 'Pengaturan Tema, Kegiatan dan Kelompok Kokurikuler hanya untuk Wakasek Kurikulum dan Admin.');
        }

        $project->delete();

        return back()->with('success', 'Tema & Kegiatan Kokurikuler berhasil dihapus.');
    }

    public function storeCocurricularScores(Request $request, KurnasCocurricularProject $project): RedirectResponse
    {
        $user = Auth::user();
        $requestedClassId = (int) $request->input('class_id', 0);
        if (! $this->canAssessCocurricular($user, $project, $requestedClassId > 0 ? $requestedClassId : null)) {
            abort(403, 'Penilaian Kokurikuler hanya dapat diisi oleh Wali Kelas / Koordinator kelas terkait.');
        }

        $setting = $this->getActiveSetting();
        if ($setting->is_locked && ! $this->canManageCocurricularSetup($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $is2025 = $setting->usesKokurikuler2025();

        $validated = $request->validate([
            'class_id' => 'nullable|integer',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.dimensions' => 'nullable|array',
            'scores.*.subdimensions' => 'nullable|array',
            'scores.*.process_notes' => 'nullable|string',
            'scores.*.generated_description' => 'nullable|string',
        ]);

        $assessableClassIds = $this->cocurricularAssessableClassIds($user, $project);
        $submittedStudentIds = collect($validated['scores'])->pluck('student_id')->map(fn ($id): int => (int) $id)->unique();
        $studentClassMap = Student::whereIn('id', $submittedStudentIds)->pluck('class_id', 'id');

        foreach ($submittedStudentIds as $sid) {
            $studentClassId = (int) ($studentClassMap->get($sid) ?? 0);
            if (! $assessableClassIds->contains($studentClassId)) {
                abort(403, 'Anda hanya dapat mengisi nilai Kokurikuler untuk peserta didik di kelas binaan Anda.');
            }
        }

        foreach ($validated['scores'] as $item) {
            $normDims = [];
            foreach (($item['dimensions'] ?? []) as $dimName => $pred) {
                if ($pred !== null && $pred !== '') {
                    $normDims[$dimName] = KurnasCocurricularProject::normalizePredicate((string) $pred, $is2025);
                }
            }

            $normSubs = [];
            foreach (($item['subdimensions'] ?? []) as $dimName => $subs) {
                if (is_array($subs)) {
                    foreach ($subs as $subName => $pred) {
                        if ($pred !== null && $pred !== '') {
                            $normSubs[$dimName][$subName] = KurnasCocurricularProject::normalizePredicate((string) $pred, $is2025);
                        }
                    }
                }
            }

            $manualDesc = trim((string) ($item['generated_description'] ?? $item['process_notes'] ?? ''));

            $score = KurnasCocurricularScore::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'student_id' => $item['student_id'],
                ],
                [
                    'dimension_scores' => $normDims,
                    'subdimension_scores' => $normSubs,
                    'process_notes' => $manualDesc !== '' ? $manualDesc : null,
                    'generated_description' => $manualDesc !== '' ? $manualDesc : null,
                ]
            );

            if ($is2025 && $manualDesc === '' && (! empty($normDims) || ! empty($normSubs))) {
                $autoNarrative = $score->buildAutoNarrative($project);
                if ($autoNarrative !== '') {
                    $score->update([
                        'generated_description' => $autoNarrative,
                        'process_notes' => $autoNarrative,
                    ]);
                }
            }
        }

        return back()->with('success', 'Penilaian Capaian Kokurikuler berhasil disimpan.');
    }

    /**
     * Unduh Template Excel (.xlsx) Nilai Kokurikuler resmi e-Rapor SMA v2025.1.
     */
    public function exportCocurricularTemplate(
        Request $request,
        KurnasCocurricularProject $project,
        KurnasScoreExcelService $excel
    ): StreamedResponse {
        $user = Auth::user();
        $classId = (int) ($request->query('class_id') ?: $project->school_class_id);
        if (! $this->canAssessCocurricular($user, $project, $classId > 0 ? $classId : null)) {
            abort(403, 'Template penilaian Kokurikuler hanya dapat diunduh oleh Wali Kelas / Koordinator kelas terkait.');
        }

        $setting = $this->getActiveSetting();
        $assessableClassIds = $this->cocurricularAssessableClassIds($user, $project);
        $studentsQuery = Student::where('is_active', true)->orderBy('name');
        if ($classId > 0) {
            $studentsQuery->where('class_id', $classId);
        } else {
            $studentsQuery->whereIn('class_id', $assessableClassIds);
            if ($project->grade && in_array($project->grade, ['X', 'XI', 'XII'], true)) {
                $studentsQuery->whereHas('schoolClass', fn ($q) => $q->where('grade', $project->grade));
            }
        }

        $students = $studentsQuery->get();
        $existingScores = KurnasCocurricularScore::where('project_id', $project->id)->get()->keyBy('student_id');
        $binary = $excel->generateCocurricularTemplateXlsx($project, $setting, $students, $existingScores);
        $slug = Str::slug($project->title, '_');

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, "Template_Kokurikuler_{$slug}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Impor Nilai Kokurikuler dari Excel (.xlsx/.xls/.csv).
     */
    public function importCocurricularScores(
        Request $request,
        KurnasCocurricularProject $project,
        KurnasScoreExcelService $excel
    ): RedirectResponse {
        $user = Auth::user();
        $requestedClassId = (int) ($request->input('class_id') ?: $project->school_class_id ?: 0);
        if (! $this->canAssessCocurricular($user, $project, $requestedClassId > 0 ? $requestedClassId : null)) {
            abort(403, 'Impor nilai Kokurikuler hanya dapat dilakukan oleh Wali Kelas / Koordinator kelas terkait.');
        }

        $setting = $this->getActiveSetting();
        if ($setting->is_locked && ! $this->canManageCocurricularSetup($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $validated = $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
            'class_id' => 'nullable|integer',
        ]);

        $assessableClassIds = $this->cocurricularAssessableClassIds($user, $project);
        $classId = (int) ($validated['class_id'] ?? $project->school_class_id ?? 0);
        $studentsQuery = Student::where('is_active', true);
        if ($classId > 0) {
            $studentsQuery->where('class_id', $classId);
        } else {
            $studentsQuery->whereIn('class_id', $assessableClassIds);
        }
        $students = $studentsQuery->get();

        $res = $excel->importCocurricularScoresFromFile($request->file('excel_file'), $project, $setting, $students);

        return back()->with('success', "Impor nilai Kokurikuler selesai: {$res['imported']} siswa diperbarui.");
    }

    /**
     * Generate Otomatis Deskripsi Kokurikuler ala e-Rapor SMA v2025.1 untuk seluruh siswa di kelas binaan.
     */
    public function generateCocurricularDescriptions(Request $request, KurnasCocurricularProject $project): RedirectResponse
    {
        $user = Auth::user();
        $classId = (int) ($request->input('class_id') ?: $request->query('class_id') ?: $project->school_class_id ?: 0);
        if (! $this->canAssessCocurricular($user, $project, $classId > 0 ? $classId : null)) {
            abort(403, 'Generate deskripsi Kokurikuler hanya dapat dilakukan oleh Wali Kelas / Koordinator kelas terkait.');
        }

        $setting = $this->getActiveSetting();
        if ($setting->is_locked && ! $this->canManageCocurricularSetup($user)) {
            return back()->with('error', 'Periode input nilai rapor sedang dikunci oleh Administrator/Kurikulum.');
        }

        $assessableClassIds = $this->cocurricularAssessableClassIds($user, $project);
        $scores = KurnasCocurricularScore::where('project_id', $project->id)
            ->whereHas('student', function ($q) use ($assessableClassIds, $classId): void {
                $q->whereIn('class_id', $assessableClassIds);
                if ($classId > 0) {
                    $q->where('class_id', $classId);
                }
            })
            ->get();
        $updated = 0;

        foreach ($scores as $score) {
            $narrative = $score->buildAutoNarrative($project);
            if ($narrative !== '') {
                $score->update([
                    'generated_description' => $narrative,
                    'process_notes' => $narrative,
                ]);
                $updated++;
            }
        }

        return back()->with('success', "Berhasil men-generate deskripsi naratif Kokurikuler untuk {$updated} peserta didik.");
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
     * Mengambil daftar kelompok mapel aktif berurutan atau fallback ke seluruh kelompok.
     *
     * @return Collection<int, KurnasSubjectGroup>
     */
    protected function getOrderedSubjectGroups(bool $transcriptOnly = false)
    {
        $query = KurnasSubjectGroup::with('subject')->where('is_active', true);
        if ($transcriptOnly) {
            $query->where('is_transcript', true);
        }
        $groups = $query->orderBy('group_type')->orderBy('order_number')->get();

        if ($groups->isEmpty()) {
            $groups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
        }

        return $groups;
    }

    /**
     * Mengambil daftar kegiatan & capaian kokurikuler siswa pada semester aktif.
     *
     * @return array{projects: Collection, scores: Collection}
     */
    protected function buildStudentCocurricularPrintData(Student $student, ?SchoolClass $schoolClass, KurnasSetting $setting): array
    {
        $grade = $schoolClass->grade ?? 'X';
        $projects = KurnasCocurricularProject::with('coordinator')
            ->where('grade', $grade)
            ->where('semester', $setting->semester)
            ->where(function ($q) use ($schoolClass): void {
                $q->whereNull('school_class_id');
                if ($schoolClass) {
                    $q->orWhere('school_class_id', $schoolClass->id);
                }
            })
            ->get();

        $scores = KurnasCocurricularScore::where('student_id', $student->id)
            ->get()
            ->keyBy('project_id');

        return [
            'projects' => $projects,
            'scores' => $scores,
        ];
    }

    /**
     * Membangun payload nilai akademik, mapel kelas aktif, gabungan IPA/IPS, ekskul, dan absensi siswa.
     *
     * @return array<string, mixed>
     */
    protected function buildStudentAcademicPrintData(Student $student, ?SchoolClass $schoolClass, KurnasSetting $setting): array
    {
        $subjectGroups = $this->getOrderedSubjectGroups();

        $scores = KurnasCourseScore::with(['courseClass.subject'])
            ->where('student_id', $student->id)
            ->where('semester', $setting->semester)
            ->when($setting->academic_year_id, function ($q, $ayId) use ($student, $setting): void {
                if (KurnasCourseScore::where('student_id', $student->id)
                    ->where('semester', $setting->semester)
                    ->where('academic_year_id', $ayId)
                    ->exists()) {
                    $q->where('academic_year_id', $ayId);
                }
            })
            ->get();

        $hasScoreValue = static fn ($sc): bool => $sc->score !== null || trim((string) $sc->full_description) !== '';
        $scoredSubjectIds = $scores
            ->filter($hasScoreValue)
            ->map(fn ($sc) => $sc->courseClass->subject_id ?? null)
            ->filter()
            ->unique()
            ->values();

        $classScoredSubjectIds = collect();
        $classSubjectIds = collect();
        if ($schoolClass) {
            $allClassCourses = CourseClass::where('class_id', $schoolClass->id)->get(['id', 'subject_id', 'is_active']);
            $classSubjectIds = $allClassCourses->where('is_active', true)->pluck('subject_id')->unique()->values();

            $allClassCourseIds = $allClassCourses->pluck('id');
            if ($allClassCourseIds->isNotEmpty()) {
                $classScoreQuery = KurnasCourseScore::whereIn('course_class_id', $allClassCourseIds)
                    ->where('semester', $setting->semester)
                    ->where(function ($q): void {
                        $q->whereNotNull('score')->orWhere(function ($sq): void {
                            $sq->whereNotNull('full_description')->where('full_description', '!=', '');
                        });
                    });
                if ($setting->academic_year_id && (clone $classScoreQuery)->where('academic_year_id', $setting->academic_year_id)->exists()) {
                    $classScoreQuery->where('academic_year_id', $setting->academic_year_id);
                }
                $scoredCcIds = $classScoreQuery->distinct()->pluck('course_class_id');
                if ($scoredCcIds->isNotEmpty()) {
                    $classScoredSubjectIds = $allClassCourses->whereIn('id', $scoredCcIds)->pluck('subject_id')->unique()->values();
                }
            }
        }

        // Ikuti e-Rapor SMA: tampilkan hanya mapel yang memang diikuti & memiliki nilai/capaian siswa,
        // lalu fallback ke mapel kelas bernilai -> mapel aktif kelas bila input kelas masih kosong.
        $allowedSubjectIds = match (true) {
            $scoredSubjectIds->isNotEmpty() => $scoredSubjectIds,
            $classScoredSubjectIds->isNotEmpty() => $classScoredSubjectIds,
            default => $classSubjectIds,
        };

        if ($allowedSubjectIds->isNotEmpty()) {
            $filtered = $subjectGroups->filter(fn ($sg): bool => $allowedSubjectIds->contains($sg->subject_id))->values();
            if ($filtered->isNotEmpty()) {
                $subjectGroups = $filtered;
            }
        }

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

        return compact('subjectGroups', 'scores', 'combinedSubjects', 'extracurriculars', 'homeroom');
    }

    /**
     * Menghitung ringkasan nilai rapor per semester 1..6 dan nilai akhir/ijazah siswa.
     *
     * @return array{subjectGroups: Collection, scoresBySubjectSemester: array<int, array<int, float|null>>, scoresBySubject: array<int, array<string, float|null>>, cumulativeAttendance: array<string, int>, extracurriculars: Collection}
     */
    protected function buildStudentMultiSemesterData(Student $student, ?KurnasTranscript $transcript, bool $transcriptOnly = false): array
    {
        $subjectGroups = $this->getOrderedSubjectGroups($transcriptOnly);
        $allCourseScores = KurnasCourseScore::with('courseClass.subject')
            ->where('student_id', $student->id)
            ->get();

        $scoresBySubjectSemester = [];
        $scoresBySubject = [];

        foreach ($subjectGroups as $group) {
            $subId = $group->subject_id;
            $scoresBySubjectSemester[$subId] = [];
            for ($sem = 1; $sem <= 6; $sem++) {
                $match = $allCourseScores->first(
                    fn ($cs): bool => ($cs->courseClass->subject_id ?? 0) === $subId && (int) $cs->semester === $sem
                );
                $scoresBySubjectSemester[$subId][$sem] = $match
                    ? (float) $match->score
                    : ($transcript?->subject_final_scores[$subId]['semesters'][$sem] ?? null);
            }

            $matches = $allCourseScores->filter(
                fn ($cs): bool => ($cs->courseClass->subject_id ?? 0) === $subId && $cs->score !== null
            );
            $avgScore = $matches->isNotEmpty()
                ? round((float) $matches->avg('score'), 2)
                : ($transcript?->subject_final_scores[$subId]['average'] ?? null);
            $examScore = $transcript?->school_exam_scores[$subId] ?? null;

            $finalScore = $avgScore;
            if ($avgScore !== null && $examScore !== null) {
                $finalScore = round(($avgScore * 0.6) + ($examScore * 0.4), 2);
            } elseif ($avgScore === null && $examScore !== null) {
                $finalScore = (float) $examScore;
            }

            $scoresBySubject[$subId] = [
                'report_average' => $avgScore,
                'exam_score' => $examScore,
                'final_score' => $finalScore,
            ];
        }

        $attendanceRecords = KurnasHomeroomRecord::where('student_id', $student->id)->get();
        $cumulativeAttendance = [
            'sick' => (int) $attendanceRecords->sum('sick'),
            'permission' => (int) $attendanceRecords->sum('permission'),
            'absent' => (int) $attendanceRecords->sum('absent'),
        ];

        $extracurriculars = KurnasExtracurricularScore::with('extracurricular')
            ->where('student_id', $student->id)
            ->get();

        $takenSubjectIds = collect($scoresBySubject)
            ->filter(fn (array $row): bool => $row['report_average'] !== null || $row['exam_score'] !== null || $row['final_score'] !== null)
            ->keys()
            ->values();
        $subjectGroups = $this->filterMultiSemesterSubjectGroups($subjectGroups, $takenSubjectIds, $student);

        return compact(
            'subjectGroups',
            'scoresBySubjectSemester',
            'scoresBySubject',
            'cumulativeAttendance',
            'extracurriculars'
        );
    }

    /**
     * Saring kelompok mapel multi-semester / SKL agar hanya menampilkan mapel yang diikuti siswa.
     *
     * @param  Collection<int, KurnasSubjectGroup>  $subjectGroups
     * @param  Collection<int, int|string>  $takenSubjectIds
     * @return Collection<int, KurnasSubjectGroup>
     */
    protected function filterMultiSemesterSubjectGroups(Collection $subjectGroups, Collection $takenSubjectIds, Student $student): Collection
    {
        if ($takenSubjectIds->isNotEmpty()) {
            $filtered = $subjectGroups->filter(fn ($sg): bool => $takenSubjectIds->contains($sg->subject_id))->values();
            if ($filtered->isNotEmpty()) {
                return $filtered;
            }
        } elseif ($student->class_id) {
            $classSubjIds = CourseClass::where('class_id', $student->class_id)->where('is_active', true)->pluck('subject_id');
            if ($classSubjIds->isNotEmpty()) {
                $filtered = $subjectGroups->filter(fn ($sg): bool => $classSubjIds->contains($sg->subject_id))->values();
                if ($filtered->isNotEmpty()) {
                    return $filtered;
                }
            }
        }

        return $subjectGroups;
    }

    /**
     * Cetak Lembar Nilai Akademik (Standar Kemendikdasmen e-Rapor SMA 2025 PPA + Kokurikuler Terintegrasi)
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

        $academicData = $this->buildStudentAcademicPrintData($student, $schoolClass, $setting);
        $cocurricularData = $this->buildStudentCocurricularPrintData($student, $schoolClass, $setting);

        return view('rapor_kurnas.print.academic', array_merge(compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity'
        ), $academicData, [
            'projects' => $cocurricularData['projects'],
            'cocurricularScores' => $cocurricularData['scores'],
        ]));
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
        $cocurricularData = $this->buildStudentCocurricularPrintData($student, $schoolClass, $setting);

        return view('rapor_kurnas.print.cocurricular', array_merge(compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity'
        ), $cocurricularData));
    }

    /**
     * Cetak Rapor Lengkap 1 Paket (Cover + Pelengkap Identitas + Akademik & Kokurikuler + Mutasi)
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

        $academicData = $this->buildStudentAcademicPrintData($student, $schoolClass, $setting);
        $cocurricularData = $this->buildStudentCocurricularPrintData($student, $schoolClass, $setting);

        return view('rapor_kurnas.print.full', array_merge(compact(
            'setting',
            'student',
            'schoolClass',
            'school',
            'identity'
        ), $academicData, [
            'projects' => $cocurricularData['projects'],
            'cocurricularScores' => $cocurricularData['scores'],
        ]));
    }

    /**
     * Simpan preferensi pengaturan cetak langsung dari Pusat Cetak / Buku Induk (e-Rapor SMA).
     */
    public function updatePrintPreferences(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user) && ! $this->isHomeroomTeacher($user)) {
            abort(403, 'Akses pengaturan hasil cetak hanya untuk Administrator Kurikulum dan Wali Kelas.');
        }

        $validated = $request->validate([
            'print_paper_size' => 'required|in:A4,F4',
            'print_margin_top' => 'required|integer|min:5|max:50',
            'print_margin_right' => 'required|integer|min:5|max:50',
            'print_margin_bottom' => 'required|integer|min:5|max:50',
            'print_margin_left' => 'required|integer|min:5|max:50',
            'print_first_page' => 'nullable|integer|min:1|max:50',
            'show_signature_image' => 'nullable|boolean',
            'headmaster_signature_position' => 'nullable|in:left_parallel,bottom_center',
            'show_homeroom_name' => 'nullable|boolean',
        ]);

        $setting = $this->getActiveSetting();
        $setting->update([
            'print_paper_size' => $validated['print_paper_size'],
            'print_margin_top' => $validated['print_margin_top'],
            'print_margin_right' => $validated['print_margin_right'],
            'print_margin_bottom' => $validated['print_margin_bottom'],
            'print_margin_left' => $validated['print_margin_left'],
            'print_first_page' => $validated['print_first_page'] ?? $setting->print_first_page,
            'show_signature_image' => $request->has('show_signature_image')
                ? $request->boolean('show_signature_image')
                : $setting->show_signature_image,
            'headmaster_signature_position' => $validated['headmaster_signature_position'] ?? $setting->headmaster_signature_position,
            'show_homeroom_name' => $request->has('show_homeroom_name')
                ? $request->boolean('show_homeroom_name')
                : $setting->show_homeroom_name,
        ]);

        return back()->with('success', 'Pengaturan hasil cetak (kertas, margin & tampilan TTD) berhasil disimpan.');
    }

    /**
     * Cetak Transkrip Nilai Rapor (Semester 1 s.d. 6) sesuai e-Rapor SMA /transkrip_nilai.
     */
    public function printTranscriptRapor(Student $student): View
    {
        if (! $this->canPrintStudentReport(Auth::user(), $student)) {
            abort(403, 'Anda tidak memiliki akses untuk mencetak transkrip nilai rapor peserta didik ini.');
        }

        $student->loadMissing(['schoolClass', 'parents']);
        $setting = $this->getActiveSetting();
        $school = SchoolSetting::pluck('value', 'key');
        $identity = SchoolIdentity::current();
        $transcript = KurnasTranscript::where('student_id', $student->id)->first();
        $multiData = $this->buildStudentMultiSemesterData($student, $transcript, false);

        return view('rapor_kurnas.print.transcript_rapor', array_merge(compact(
            'setting',
            'student',
            'school',
            'identity',
            'transcript'
        ), $multiData));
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

        $courseClasses = $this->resolveClassCourseClassesForReport($schoolClass, $setting);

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
     * Saring daftar rombel mata pelajaran milik kelas untuk Leger & ekspor agar bebas mapel nyasar 0-nilai
     * dan duplikat, serta terurut sesuai struktur kelompok mapel aktif.
     *
     * @return Collection<int, CourseClass>
     */
    protected function resolveClassCourseClassesForReport(SchoolClass $schoolClass, KurnasSetting $setting): Collection
    {
        $orderedGroups = $this->getOrderedSubjectGroups();
        $orderBySubjectId = [];
        foreach ($orderedGroups->values() as $idx => $sg) {
            $orderBySubjectId[(int) $sg->subject_id] = $idx;
        }

        $candidates = CourseClass::with('subject')
            ->where('class_id', $schoolClass->id)
            ->get();

        if ($candidates->isEmpty()) {
            return $candidates;
        }

        $scoreCounts = KurnasCourseScore::whereIn('course_class_id', $candidates->pluck('id'))
            ->where('semester', $setting->semester)
            ->where(function ($q): void {
                $q->whereNotNull('score')->orWhere(function ($sq): void {
                    $sq->whereNotNull('full_description')->where('full_description', '!=', '');
                });
            })
            ->selectRaw('course_class_id, COUNT(*) as cnt')
            ->groupBy('course_class_id')
            ->pluck('cnt', 'course_class_id');

        if (! empty($orderBySubjectId)) {
            $filtered = $candidates->filter(
                fn (CourseClass $cc): bool => isset($orderBySubjectId[(int) $cc->subject_id]) || ((int) ($scoreCounts->get($cc->id) ?? 0)) > 0
            );
            if ($filtered->isNotEmpty()) {
                $candidates = $filtered;
            }
        }

        if ($scoreCounts->isNotEmpty()) {
            $candidates = $candidates->filter(fn (CourseClass $cc): bool => ((int) ($scoreCounts->get($cc->id) ?? 0)) > 0);
        } else {
            $activeOnly = $candidates->where('is_active', true);
            if ($activeOnly->isNotEmpty()) {
                $candidates = $activeOnly;
            }
        }

        return $candidates
            ->sortByDesc(fn (CourseClass $cc): int => (int) ($scoreCounts->get($cc->id) ?? 0))
            ->unique('subject_id')
            ->sortBy(fn (CourseClass $cc): array => [
                $orderBySubjectId[(int) $cc->subject_id] ?? 9999,
                $cc->id,
            ])
            ->values();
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

        $courseClasses = $this->resolveClassCourseClassesForReport($schoolClass, $setting);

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
     * Export Leger Nilai Semua Semester ke CSV (setara Download Leger Semua Semester e-Rapor SMA v2025.1).
     */
    public function exportLegerAllSemestersCsv(SchoolClass $schoolClass): StreamedResponse
    {
        if (! $this->canAccessClassReport(Auth::user(), $schoolClass)) {
            abort(403, 'Anda tidak memiliki akses untuk mengekspor leger multi-semester kelas ini.');
        }

        $students = Student::where('class_id', $schoolClass->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $subjectGroups = $this->getOrderedSubjectGroups();
        $studentIds = $students->pluck('id')->all();

        $allScores = KurnasCourseScore::with(['courseClass.subject', 'academicYear'])
            ->whereIn('student_id', $studentIds)
            ->get();

        $periods = $allScores
            ->filter(fn ($s): bool => $s->academic_year_id && $s->semester)
            ->map(fn ($s): array => [
                'year_id' => (int) $s->academic_year_id,
                'year_name' => (string) ($s->academicYear?->name ?? 'TA'),
                'semester' => (string) $s->semester,
                'key' => $s->academic_year_id.'|'.$s->semester,
            ])
            ->unique('key')
            ->sortBy(fn ($p): string => sprintf('%06d-%s', $p['year_id'], $p['semester']))
            ->values();

        if ($periods->isEmpty()) {
            $setting = $this->getActiveSetting();
            $periods = collect([[
                'year_id' => (int) $setting->academic_year_id,
                'year_name' => (string) ($setting->academicYear?->name ?? 'TA'),
                'semester' => (string) $setting->semester,
                'key' => $setting->academic_year_id.'|'.$setting->semester,
            ]]);
        }

        $scoreIndex = [];
        $scoredSubjectIdsAll = [];
        foreach ($allScores as $sc) {
            $subId = $sc->courseClass?->subject_id;
            if (! $subId) {
                continue;
            }
            $pKey = $sc->academic_year_id.'|'.$sc->semester;
            $scoreIndex[$sc->student_id][$subId][$pKey] = $sc->score;
            if ($sc->score !== null) {
                $scoredSubjectIdsAll[$subId] = true;
            }
        }
        if (! empty($scoredSubjectIdsAll)) {
            $filteredGroups = $subjectGroups->filter(fn ($sg): bool => isset($scoredSubjectIdsAll[$sg->subject_id]))->values();
            if ($filteredGroups->isNotEmpty()) {
                $subjectGroups = $filteredGroups;
            }
        } else {
            $classSubjIds = CourseClass::where('class_id', $schoolClass->id)->where('is_active', true)->pluck('subject_id');
            if ($classSubjIds->isNotEmpty()) {
                $filteredGroups = $subjectGroups->filter(fn ($sg): bool => $classSubjIds->contains($sg->subject_id))->values();
                if ($filteredGroups->isNotEmpty()) {
                    $subjectGroups = $filteredGroups;
                }
            }
        }

        $filename = 'leger_semua_semester_'.Str::slug($schoolClass->name).'_'.date('Ymd').'.csv';

        return response()->stream(function () use ($students, $subjectGroups, $periods, $scoreIndex): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            $headers = ['NO', 'NIS', 'NISN', 'NAMA SISWA'];
            foreach ($subjectGroups as $sg) {
                $short = $sg->short_name ?: ($sg->subject?->code ?: $sg->display_name);
                foreach ($periods as $p) {
                    $semTag = $p['semester'] === '2' ? 'Gnp' : 'Gjl';
                    $headers[] = "{$short} ({$p['year_name']} {$semTag})";
                }
            }
            $headers[] = 'RATA-RATA KUMULATIF';
            fputcsv($handle, $headers);

            foreach ($students as $index => $st) {
                $row = [$index + 1, $st->nis ?? '-', $st->nisn ?? '-', $st->name];
                $total = 0.0;
                $count = 0;

                foreach ($subjectGroups as $sg) {
                    foreach ($periods as $p) {
                        $val = $scoreIndex[$st->id][$sg->subject_id][$p['key']] ?? null;
                        if ($val !== null) {
                            $num = round((float) $val, 2);
                            $total += $num;
                            $count++;
                            $row[] = $num;
                        } else {
                            $row[] = '-';
                        }
                    }
                }

                $row[] = $count > 0 ? number_format($total / $count, 2, '.', '') : '0.00';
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

        $subjectGroups = $this->getOrderedSubjectGroups(true);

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
            } elseif ($avgScore === null && $examScore !== null) {
                $finalScore = (float) $examScore;
            }

            $scoresBySubject[$subId] = [
                'report_average' => $avgScore,
                'exam_score' => $examScore,
                'final_score' => $finalScore,
            ];
        }

        $takenSklSubjectIds = collect($scoresBySubject)
            ->filter(fn (array $row): bool => $row['report_average'] !== null || $row['exam_score'] !== null || $row['final_score'] !== null)
            ->keys()
            ->values();
        $subjectGroups = $this->filterMultiSemesterSubjectGroups($subjectGroups, $takenSklSubjectIds, $student);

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
            'semester_ordinal' => 'nullable|integer|min:1|max:2',
            'report_date' => 'required|date',
            'report_place' => 'required|string|max:100',
            'headmaster_name' => $isPartialTitimangsa ? 'nullable|string|max:150' : 'required|string|max:150',
            'headmaster_nip' => 'nullable|string|max:50',
            'headmaster_label' => 'nullable|string|max:100',
            'nip_label' => 'nullable|string|max:100',
            'headmaster_signature_position' => 'nullable|in:left_parallel,bottom_center',
            'walas_empty_page_signature' => 'nullable|boolean',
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
                'semester_ordinal' => $validated['semester_ordinal'] ?? ($setting->semester_ordinal ?: (int) $setting->semester),
                'report_place' => $validated['report_place'],
                'report_date' => $validated['report_date'],
                'headmaster_label' => $validated['headmaster_label'] ?? $setting->headmaster_label,
                'nip_label' => $validated['nip_label'] ?? $setting->nip_label,
                'headmaster_signature_position' => $validated['headmaster_signature_position'] ?? $setting->headmaster_signature_position,
                'walas_empty_page_signature' => $request->has('walas_empty_page_signature')
                    ? $request->boolean('walas_empty_page_signature')
                    : $setting->walas_empty_page_signature,
                'show_homeroom_name' => $request->has('show_homeroom_name')
                    ? $request->boolean('show_homeroom_name')
                    : $setting->show_homeroom_name,
            ]);

            return back()->with('success', 'Titimangsa & tanggal rapor berhasil diperbarui.');
        }

        $data = [
            'academic_year_id' => $validated['academic_year_id'],
            'semester' => $validated['semester'],
            'report_date' => $validated['report_date'],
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
            'is_published_to_students' => $request->boolean('is_published_to_students'),
            'show_signature_image' => $request->has('show_signature_image'),
            'show_homeroom_name' => $request->has('show_homeroom_name') ? $request->boolean('show_homeroom_name') : $setting->show_homeroom_name,
        ];

        if ($request->hasFile('headmaster_signature')) {
            $data['headmaster_signature'] = $this->storePublicKurnasImage($request->file('headmaster_signature'), 'ttd_kepsek');
        }

        if ($request->hasFile('school_stamp')) {
            $data['school_stamp'] = $this->storePublicKurnasImage($request->file('school_stamp'), 'stempel_sekolah');
        }

        $setting->update($data);

        return back()->with('success', 'Pengaturan Rapor Kurnas berhasil diperbarui.');
    }

    /**
     * Menyimpan gambar ke storage/public kurnas serta menyalin ke public/storage untuk kompatibilitas hosting.
     */
    protected function storePublicKurnasImage(UploadedFile $file, string $prefix, string $folder = 'kurnas'): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'png';
        $filename = $prefix.'_'.time().'_'.Str::random(5).'.'.$ext;
        $path = $file->storeAs($folder, $filename, 'public');
        try {
            $publicDir = public_path('storage/'.$folder);
            if (! is_dir($publicDir)) {
                @mkdir($publicDir, 0755, true);
            }
            @copy(Storage::disk('public')->path($path), public_path('storage/'.$path));
        } catch (\Throwable $e) {
        }

        return $path;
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

    /**
     * Atur atau toggle visibilitas Rapor Kurnas di Portal Siswa & Portal Orang Tua Tanpa Login.
     */
    public function togglePublish(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses publikasi rapor siswa hanya untuk Administrator dan Tim Kurikulum.');
        }

        $setting = $this->getActiveSetting();
        $newValue = $request->has('published')
            ? $request->boolean('published')
            : ! $setting->is_published_to_students;

        $setting->update(['is_published_to_students' => $newValue]);

        $status = $newValue
            ? 'DITAMPILKAN ke Siswa & Orang Tua'
            : 'JANGAN TAMPILKAN (Disembunyikan dari Siswa & Portal Orang Tua)';

        return back()->with('success', "Status tampil Rapor Kurnas berhasil diubah menjadi {$status}.");
    }

    public function updateSubjectGroups(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Pengaturan Struktur Mapel hanya untuk Administrator dan Tim Kurikulum.');
        }

        $validated = $request->validate([
            'mappings' => 'required|array',
            'mappings.*.id' => 'required|exists:kurnas_subject_groups,id',
            'mappings.*.group_type' => 'required|in:A,B,C,D,E,F,H,I,J',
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
     * Simpan nama & status Kelompok Mapel e-Rapor SMA (/data_kelompok).
     */
    public function updateSubjectGroupLabels(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses pengelolaan kelompok mapel hanya untuk Administrator Kurikulum.');
        }

        $validated = $request->validate([
            'groups' => 'required|array',
            'groups.*.name' => 'required|string|max:120',
            'groups.*.active' => 'nullable|boolean',
        ]);

        $clean = [];
        foreach ($validated['groups'] as $code => $item) {
            $clean[(string) $code] = [
                'name' => trim($item['name']),
                'active' => (bool) ($item['active'] ?? false),
            ];
        }

        $setting = $this->getActiveSetting();
        $setting->update(['subject_group_labels' => $clean]);

        return back()->with('success', 'Data Kelompok Mata Pelajaran berhasil diperbarui.');
    }

    /**
     * Simpan pengaturan Template SKL & Transkrip Ijazah (e-Rapor SMA /setting_transkrip).
     */
    public function updateSklTemplateSettings(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses Setting SKL & Transkrip hanya untuk Administrator Kurikulum.');
        }

        $validated = $request->validate([
            'skl_number_prefix' => 'nullable|string|max:120',
            'skl_announcement_number' => 'nullable|string|max:120',
            'skl_opening_text' => 'nullable|string|max:2000',
            'skl_closing_text' => 'nullable|string|max:2000',
            'skl_score_column_title' => 'nullable|string|max:60',
            'skl_score_decimals' => 'required|integer|min:0|max:2',
            'skl_average_decimals' => 'required|integer|min:0|max:2',
            'skl_student_name_format' => 'required|in:upper,title,original',
            'skl_kop_percentage' => 'required|integer|min:40|max:100',
            'skl_show_average_row' => 'nullable|boolean',
            'skl_show_photo' => 'nullable|boolean',
            'skl_show_curriculum_col' => 'nullable|boolean',
        ]);

        $setting = $this->getActiveSetting();
        $setting->update([
            'skl_number_prefix' => $validated['skl_number_prefix'] ?? $setting->skl_number_prefix,
            'skl_announcement_number' => $validated['skl_announcement_number'] ?? null,
            'skl_opening_text' => $validated['skl_opening_text'] ?? null,
            'skl_closing_text' => $validated['skl_closing_text'] ?? null,
            'skl_score_column_title' => $validated['skl_score_column_title'] ?: 'Nilai US',
            'skl_score_decimals' => $validated['skl_score_decimals'],
            'skl_average_decimals' => $validated['skl_average_decimals'],
            'skl_student_name_format' => $validated['skl_student_name_format'],
            'skl_kop_percentage' => $validated['skl_kop_percentage'],
            'skl_show_average_row' => $request->has('skl_show_average_row') ? $request->boolean('skl_show_average_row') : true,
            'skl_show_photo' => $request->has('skl_show_photo') ? $request->boolean('skl_show_photo') : true,
            'skl_show_curriculum_col' => $request->has('skl_show_curriculum_col') ? $request->boolean('skl_show_curriculum_col') : false,
        ]);

        return back()->with('success', 'Pengaturan Template SKL & Transkrip Nilai berhasil disimpan.');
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
        $isCurriculum = $this->isCurriculumAdmin($user);
        $isCounselor = $this->isCounselorTeacher($user);
        $isHomeroom = $this->isHomeroomTeacher($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        $isRestrictedToWalas = ! $isCurriculum && ! $isCounselor && $isHomeroom && $myHomeroomClass;
        $isPureTeacher = ! $isCurriculum && ! $isCounselor && ! $isHomeroom;

        $selectedGrade = (string) $request->query('grade', 'all');
        $selectedClassIdRaw = $request->query('class_id', 'all');
        $academicYearId = $request->query('academic_year_id', $setting->academic_year_id);
        $semester = $request->query('semester', $setting->semester);

        if ($isRestrictedToWalas) {
            $availableClasses = collect([$myHomeroomClass]);
            $gradeClassCounts = collect([$myHomeroomClass->grade => 1]);
            $totalAllClasses = 1;
            $selectedGrade = (string) ($myHomeroomClass->grade ?? 'all');
            $selectedClassId = (int) $myHomeroomClass->id;
            $matchedClass = $myHomeroomClass;
        } elseif ($isPureTeacher && $user?->teacher) {
            $taughtClassIds = CourseClass::where('teacher_id', $user->teacher->id)->where('is_active', true)->pluck('class_id')->unique();
            $availableClasses = SchoolClass::whereIn('id', $taughtClassIds)->get()
                ->sortBy(fn (SchoolClass $c): string => ($c->grade ?? '').'|'.$c->name, SORT_NATURAL)
                ->values();
            $gradeClassCounts = $availableClasses->groupBy('grade')->map->count();
            $totalAllClasses = $availableClasses->count();
            $selectedClassId = 'all';
            $matchedClass = null;
            if ($selectedClassIdRaw !== 'all' && is_numeric($selectedClassIdRaw)) {
                $matchedClass = $availableClasses->firstWhere('id', (int) $selectedClassIdRaw);
                if ($matchedClass) {
                    $selectedClassId = (int) $matchedClass->id;
                }
            }
        } else {
            $gradeClassCounts = SchoolClass::query()
                ->selectRaw('grade, COUNT(*) as total')
                ->groupBy('grade')
                ->pluck('total', 'grade');
            $totalAllClasses = (int) $gradeClassCounts->sum();

            $availableClassesQuery = SchoolClass::query();
            if ($selectedGrade !== 'all') {
                $availableClassesQuery->where('grade', $selectedGrade);
            }
            $availableClasses = $availableClassesQuery->get()
                ->sortBy(fn (SchoolClass $c): string => ($c->grade ?? '').'|'.$c->name, SORT_NATURAL)
                ->values();

            $selectedClassId = 'all';
            $matchedClass = null;
            if ($selectedClassIdRaw !== 'all' && is_numeric($selectedClassIdRaw)) {
                $matchedClass = $availableClasses->firstWhere('id', (int) $selectedClassIdRaw);
                if ($matchedClass) {
                    $selectedClassId = (int) $matchedClass->id;
                }
            }
        }

        $studentCountsByClass = Student::whereIn('class_id', $availableClasses->pluck('id'))
            ->where('is_active', true)
            ->selectRaw('class_id, COUNT(*) as total')
            ->groupBy('class_id')
            ->pluck('total', 'class_id');

        if ($isRestrictedToWalas) {
            $classes = collect([$myHomeroomClass->loadMissing('homeroomTeacher')]);
        } else {
            $classesQuery = SchoolClass::with(['homeroomTeacher']);
            if ($isPureTeacher) {
                $classesQuery->whereIn('id', $availableClasses->pluck('id'));
            }
            if ($selectedGrade !== 'all') {
                $classesQuery->where('grade', $selectedGrade);
            }
            if ($selectedClassId !== 'all') {
                $classesQuery->where('id', $selectedClassId);
            }
            $classes = $classesQuery->get()
                ->sortBy(fn (SchoolClass $c): string => ($c->grade ?? '').'|'.$c->name, SORT_NATURAL)
                ->values();
        }
        $classIds = $classes->pluck('id');

        // Ambil Course Classes
        $courseClassesQuery = CourseClass::with(['subject', 'teacher', 'schoolClass'])
            ->whereIn('class_id', $classIds)
            ->where('is_active', true);
        if ($isPureTeacher && $user?->teacher) {
            $courseClassesQuery->where('teacher_id', $user->teacher->id);
        }
        $activeSubjectIds = $this->getOrderedSubjectGroups()->pluck('subject_id');
        if ($activeSubjectIds->isNotEmpty()) {
            $courseClassesQuery->whereIn('subject_id', $activeSubjectIds);
        }

        $rawCourseClasses = $courseClassesQuery->get();
        $scoreCountsByCc = KurnasCourseScore::whereIn('course_class_id', $rawCourseClasses->pluck('id'))
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester)
            ->whereNotNull('score')
            ->selectRaw('course_class_id, COUNT(*) as cnt')
            ->groupBy('course_class_id')
            ->pluck('cnt', 'course_class_id');

        $courseClasses = $rawCourseClasses
            ->sortByDesc(fn (CourseClass $cc): int => (int) ($scoreCountsByCc->get($cc->id) ?? 0))
            ->unique(fn (CourseClass $cc): string => $cc->class_id.'|'.$cc->subject_id)
            ->sortBy(fn (CourseClass $cc): string => ($cc->schoolClass?->name ?? '').'|'.($cc->subject?->name ?? ''), SORT_NATURAL)
            ->values();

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

        // Monitoring Kokurikuler (tidak ditampilkan untuk Guru Mapel murni sesuai /status_nilaiguru e-Rapor)
        if ($isPureTeacher) {
            $homeroomMonitoring = [];
            $completedHomerooms = 0;
            $projectMonitoring = [];
        } else {
            $effectiveProjectGrade = $matchedClass
                ? $matchedClass->grade
                : ($selectedGrade !== 'all' ? $selectedGrade : null);

            $projects = KurnasCocurricularProject::where('academic_year_id', $academicYearId)
                ->where('semester', $semester)
                ->when($effectiveProjectGrade !== null, function ($q) use ($effectiveProjectGrade): void {
                    $q->where('grade', $effectiveProjectGrade);
                })
                ->when($selectedClassId !== 'all', function ($q) use ($selectedClassId): void {
                    $q->where(function ($sq) use ($selectedClassId): void {
                        $sq->whereNull('school_class_id')->orWhere('school_class_id', $selectedClassId);
                    });
                })
                ->with('coordinator')
                ->get();

            $projectMonitoring = [];
            foreach ($projects as $proj) {
                $targetQuery = Student::whereHas('schoolClass', function ($q) use ($proj): void {
                    $q->where('grade', $proj->grade);
                })->where('is_active', true);

                if ($proj->school_class_id) {
                    $targetQuery->where('class_id', $proj->school_class_id);
                } elseif ($selectedClassId !== 'all') {
                    $targetQuery->where('class_id', $selectedClassId);
                }
                $totalTargetStudents = $targetQuery->count();

                $effectiveClassFilter = $proj->school_class_id ?: ($selectedClassId !== 'all' ? $selectedClassId : null);
                $scoredStudents = KurnasCocurricularScore::where('project_id', $proj->id)
                    ->when($effectiveClassFilter !== null, function ($q) use ($effectiveClassFilter): void {
                        $q->whereHas('student', fn ($sq) => $sq->where('class_id', $effectiveClassFilter));
                    })
                    ->distinct('student_id')
                    ->count('student_id');

                $projectMonitoring[] = [
                    'project' => $proj,
                    'total_students' => $totalTargetStudents,
                    'scored_students' => $scoredStudents,
                    'percentage' => $totalTargetStudents > 0 ? (int) round(($scoredStudents / $totalTargetStudents) * 100) : 0,
                ];
            }
        }

        $overallProgress = $totalCourseClasses > 0 ? (int) round(($completedCourses / $totalCourseClasses) * 100) : 0;

        return view('rapor_kurnas.monitoring.index', compact(
            'setting',
            'classes',
            'availableClasses',
            'selectedGrade',
            'selectedClassId',
            'gradeClassCounts',
            'totalAllClasses',
            'studentCountsByClass',
            'monitoringData',
            'homeroomMonitoring',
            'projectMonitoring',
            'totalCourseClasses',
            'completedCourses',
            'completedHomerooms',
            'overallProgress',
            'isCurriculum',
            'isCounselor',
            'isHomeroom',
            'isRestrictedToWalas',
            'isPureTeacher'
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
        $subjectGroups = $this->getOrderedSubjectGroups(true);
        $selectedSubjectId = (int) $request->query('subject_id', $subjectGroups->first()?->subject_id ?? $subjects->first()?->id ?? 0);

        return view('rapor_kurnas.diploma.index', compact(
            'setting',
            'classes',
            'selectedClassId',
            'selectedClass',
            'students',
            'subjects',
            'subjectGroups',
            'selectedSubjectId'
        ));
    }

    /**
     * Simpan Nilai Transkrip / Ujian Sekolah per Mata Pelajaran Kelas XII (e-Rapor SMA /input_nilaiijazah).
     */
    public function storeSchoolExamScores(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        $isGrade12Homeroom = $myHomeroomClass && $myHomeroomClass->grade === 'XII';

        if (! $isCurriculum && ! $isGrade12Homeroom) {
            abort(403, 'Akses Input Nilai Transkrip Ijazah hanya untuk Administrator Kurikulum dan Wali Kelas XII.');
        }

        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:students,id',
            'scores.*.exam_score' => 'nullable|numeric|min:0|max:100',
        ]);

        $subjectId = (int) $validated['subject_id'];
        foreach ($validated['scores'] as $row) {
            $transcript = KurnasTranscript::firstOrCreate(
                ['student_id' => $row['student_id']],
                ['status_graduation' => 'LULUS']
            );
            $examScores = is_array($transcript->school_exam_scores) ? $transcript->school_exam_scores : [];
            if ($row['exam_score'] !== null && $row['exam_score'] !== '') {
                $examScores[$subjectId] = round((float) $row['exam_score'], 2);
            } else {
                unset($examScores[$subjectId]);
            }
            $transcript->update(['school_exam_scores' => $examScores]);
        }

        return back()->with('success', 'Nilai Ujian Sekolah / Transkrip Ijazah berhasil disimpan.');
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
        $multiData = $this->buildStudentMultiSemesterData($student, $transcript, true);

        return view('rapor_kurnas.print.diploma', array_merge(compact(
            'setting',
            'student',
            'transcript',
            'school',
            'identity'
        ), [
            'subjectGroups' => $multiData['subjectGroups'],
            'scoresBySubject' => $multiData['scoresBySubject'],
        ]));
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
        $multiData = $this->buildStudentMultiSemesterData($student, $transcript, false);

        return view('rapor_kurnas.print.buku_induk', array_merge(compact(
            'setting',
            'student',
            'school',
            'identity',
            'transcript'
        ), $multiData));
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
        $multiData = [
            'subjectGroups' => collect(),
            'scoresBySubjectSemester' => [],
            'scoresBySubject' => [],
        ];
        $descriptionsBySubjectSemester = [];

        $canViewUnpublished = $this->isCurriculumAdmin($user)
            || ($user && $user->teacher && $student?->schoolClass?->homeroom_teacher_id === $user->teacher->id);

        if ($student && ($setting->is_published_to_students || $canViewUnpublished)) {
            $scores = KurnasCourseScore::with(['courseClass.subject', 'courseClass.teacher'])
                ->where('student_id', $student->id)
                ->where('semester', $setting->semester)
                ->when($setting->academic_year_id, function ($q, $ayId) use ($student, $setting): void {
                    if (KurnasCourseScore::where('student_id', $student->id)
                        ->where('semester', $setting->semester)
                        ->where('academic_year_id', $ayId)
                        ->exists()) {
                        $q->where('academic_year_id', $ayId);
                    }
                })
                ->whereNotNull('score')
                ->get()
                ->unique(fn ($sc) => $sc->courseClass?->subject_id ?? $sc->id)
                ->values();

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

            $transcript = KurnasTranscript::where('student_id', $student->id)->first();
            $multiData = $this->buildStudentMultiSemesterData($student, $transcript, false);
            $allHistoryScores = KurnasCourseScore::with('courseClass.subject')
                ->where('student_id', $student->id)
                ->get();
            foreach ($allHistoryScores as $hist) {
                $sid = $hist->courseClass->subject_id ?? 0;
                $sem = (int) $hist->semester;
                if ($sid > 0 && $sem >= 1 && $sem <= 6) {
                    $descriptionsBySubjectSemester[$sid][$sem] = $hist->full_description;
                }
            }
        }

        return view('rapor_kurnas.student.report', compact(
            'setting',
            'student',
            'scores',
            'extracurriculars',
            'homeroom',
            'cocurricularProjects',
            'multiData',
            'descriptionsBySubjectSemester'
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
        $isCurriculum = $this->isCurriculumAdmin($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        $isHomeroom = ! $isCurriculum && $this->isHomeroomTeacher($user) && $myHomeroomClass;
        $tab = $request->get('tab', $isHomeroom ? 'siswa' : 'sekolah');

        if (! $isCurriculum && ! ($isHomeroom && in_array($tab, ['siswa', 'fotosiswa'], true))) {
            abort(403, 'Akses terbatas untuk Administrator Referensi e-Rapor.');
        }

        $setting = $this->getActiveSetting();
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
        $subjectGroups = collect();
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
            case 'fotosiswa':
                $q = Student::with(['schoolClass', 'parents'])->orderBy('name');
                if ($isHomeroom) {
                    $q->where('class_id', $myHomeroomClass->id);
                }
                if ($search) {
                    $q->where(fn ($sub) => $sub->where('name', 'like', "%$search%")->orWhere('nisn', 'like', "%$search%")->orWhere('nis', 'like', "%$search%"));
                }
                if (! $isHomeroom && $request->get('class_id')) {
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

            case 'kelompok':
            case 'mapping':
                $subjectGroups = KurnasSubjectGroup::with('subject')->orderBy('group_type')->orderBy('order_number')->get();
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
            case 'titimangsa':
                $homeroomClasses = SchoolClass::with('homeroomTeacher')->orderBy('grade')->orderBy('name')->get();
                break;
        }

        $allClasses = $isHomeroom ? collect([$myHomeroomClass]) : SchoolClass::orderBy('name')->get();
        $allTeachers = Teacher::where('is_active', true)->orderBy('name')->get();
        $allSubjects = Subject::orderBy('name')->get();

        return view('rapor_kurnas.references.index', compact(
            'setting',
            'tab',
            'search',
            'isCurriculum',
            'isHomeroom',
            'myHomeroomClass',
            'schoolIdentity',
            'teachers',
            'students',
            'classes',
            'subjects',
            'courses',
            'extracurriculars',
            'subjectGroupMap',
            'subjectGroups',
            'homeroomClasses',
            'allClasses',
            'allTeachers',
            'allSubjects'
        ));
    }

    /**
     * Upload/hapus Logo Pemda, Logo Sekolah, Kop Sekolah, TTD KS/Stempel & TTD Wali Kelas (e-Rapor /data_logottd).
     */
    public function uploadLogoTtd(Request $request): RedirectResponse
    {
        if (! $this->isCurriculumAdmin()) {
            abort(403, 'Akses unggah Logo & TTD hanya untuk Administrator Kurikulum.');
        }

        $validated = $request->validate([
            'asset_type' => 'required|in:pemda_logo,school_logo,kop_image,headmaster_signature,school_stamp,teacher_signature',
            'action_mode' => 'nullable|in:upload,delete',
            'teacher_id' => 'nullable|exists:teachers,id',
            'file' => 'nullable|image|max:2048',
        ]);

        $assetType = $validated['asset_type'];
        $isDelete = ($validated['action_mode'] ?? 'upload') === 'delete';
        $setting = $this->getActiveSetting();

        if ($assetType === 'teacher_signature') {
            $teacher = Teacher::findOrFail($validated['teacher_id']);
            if ($isDelete) {
                $teacher->update(['signature_path' => null]);

                return back()->with('success', "Tanda tangan Wali Kelas {$teacher->name} berhasil dihapus.");
            }
            if (! $request->hasFile('file')) {
                return back()->with('error', 'Harap pilih file gambar tanda tangan terlebih dahulu.');
            }
            $path = $this->storePublicKurnasImage($request->file('file'), 'ttd_walas_'.$teacher->id);
            $teacher->update(['signature_path' => $path]);

            return back()->with('success', "Tanda tangan Wali Kelas {$teacher->name} berhasil disimpan.");
        }

        if ($isDelete) {
            $setting->update([$assetType => null]);

            return back()->with('success', 'Gambar referensi berhasil dihapus.');
        }

        if (! $request->hasFile('file')) {
            return back()->with('error', 'Harap pilih file gambar terlebih dahulu (.png/.jpg, maks 2 MB).');
        }

        $path = $this->storePublicKurnasImage($request->file('file'), $assetType);
        $setting->update([$assetType => $path]);

        if ($assetType === 'kop_image') {
            SchoolIdentity::current()->update(['header_image_path' => $path]);
        }

        return back()->with('success', 'Asset Logo / Kop / Tanda Tangan berhasil diunggah.');
    }

    /**
     * Upload/hapus foto resmi peserta didik (/foto_siswa).
     */
    public function uploadStudentPhoto(Request $request, Student $student): RedirectResponse
    {
        $user = Auth::user();
        $isAllowed = $this->isCurriculumAdmin($user)
            || ($user?->teacher && $student->class_id && $student->schoolClass?->homeroom_teacher_id === $user->teacher->id);
        if (! $isAllowed) {
            abort(403, 'Akses pengelolaan foto siswa hanya untuk Administrator Kurikulum atau Wali Kelas bersangkutan.');
        }

        if ($request->input('action_mode') === 'delete') {
            $student->update(['photo' => null]);

            return back()->with('success', "Foto {$student->name} berhasil dihapus.");
        }

        $request->validate(['photo' => 'required|image|max:2048']);
        $path = $this->storePublicKurnasImage($request->file('photo'), 'siswa_'.$student->id, 'students/photos');
        $student->update(['photo' => $path]);

        return back()->with('success', "Foto resmi {$student->name} berhasil diperbarui.");
    }

    /**
     * Ekspor template CSV Pelengkap Identitas Siswa (e-Rapor /importdata_editsiswa).
     */
    public function exportStudentComplementTemplate(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        if (! $isCurriculum && ! ($this->isHomeroomTeacher($user) && $myHomeroomClass)) {
            abort(403, 'Akses ekspor format pelengkap siswa hanya untuk Administrator Kurikulum atau Wali Kelas.');
        }

        $classId = $isCurriculum ? $request->query('class_id') : $myHomeroomClass->id;
        $query = Student::with(['schoolClass', 'parents'])->where('is_active', true)->orderBy('name');
        if ($classId) {
            $query->where('class_id', $classId);
        }
        $students = $query->get();

        return response()->stream(function () use ($students): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'NISN',
                'NIS',
                'Nama Siswa',
                'Tempat Lahir',
                'Tanggal Lahir (YYYY-MM-DD)',
                'Agama',
                'Status dalam Keluarga',
                'Anak ke',
                'Alamat Siswa',
                'Telepon Siswa',
                'Sekolah Asal',
                'Diterima di Kelas',
                'Diterima Tanggal (YYYY-MM-DD)',
                'Nama Ayah',
                'Pekerjaan Ayah',
                'Nama Ibu',
                'Pekerjaan Ibu',
                'Alamat Ortu',
                'Nama Wali',
                'Pekerjaan Wali',
                'Telepon Wali',
            ], ';');

            foreach ($students as $st) {
                $father = $st->parents->firstWhere('relation_type', 'AYAH');
                $mother = $st->parents->firstWhere('relation_type', 'IBU');
                $guardian = $st->parents->firstWhere('relation_type', 'WALI');
                fputcsv($handle, [
                    $st->nisn ?? '',
                    $st->nis ?? '',
                    $st->name,
                    $st->birth_place ?? '',
                    $st->birth_date ? $st->birth_date->format('Y-m-d') : '',
                    $st->religion ?? '',
                    $st->living_with ?? 'Anak Kandung',
                    $st->child_order ?? '',
                    $st->address ?? '',
                    $st->phone ?? '',
                    $st->previous_school ?? '',
                    $st->admission_class ?? '',
                    $st->admission_date ? $st->admission_date->format('Y-m-d') : '',
                    $st->father_name ?: ($father?->name ?? ''),
                    $father?->occupation ?? '',
                    $st->mother_name ?: ($mother?->name ?? ''),
                    $mother?->occupation ?? '',
                    $father?->address ?: ($mother?->address ?? ''),
                    $guardian?->name ?? '',
                    $guardian?->occupation ?? '',
                    $guardian?->phone ?? '',
                ], ';');
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="format_pelengkap_siswa_erapor.csv"',
        ]);
    }

    /**
     * Impor CSV Pelengkap Siswa secara massal (e-Rapor /importdata_editsiswa).
     */
    public function importStudentComplement(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $isCurriculum = $this->isCurriculumAdmin($user);
        $myHomeroomClass = $user?->teacher?->homeroomClass;
        if (! $isCurriculum && ! ($this->isHomeroomTeacher($user) && $myHomeroomClass)) {
            abort(403, 'Akses impor pelengkap siswa hanya untuk Administrator Kurikulum atau Wali Kelas.');
        }

        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:5120']);
        $lines = file($request->file('csv_file')->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! $lines || count($lines) < 2) {
            return back()->with('error', 'Berkas CSV pelengkap siswa kosong atau tidak memiliki baris data.');
        }

        $delimiter = str_contains($lines[0], ';') ? ';' : ',';
        $updated = 0;

        foreach (array_slice($lines, 1) as $rawLine) {
            $cols = str_getcsv($rawLine, $delimiter);
            $nisn = trim((string) ($cols[0] ?? ''));
            $nis = trim((string) ($cols[1] ?? ''));
            if ($nisn === '' && $nis === '') {
                continue;
            }

            $student = Student::where(function ($q) use ($nisn, $nis): void {
                if ($nisn !== '') {
                    $q->where('nisn', $nisn);
                } else {
                    $q->where('nis', $nis);
                }
            })->when(! $isCurriculum && $myHomeroomClass, fn ($q) => $q->where('class_id', $myHomeroomClass->id))->first();

            if (! $student) {
                continue;
            }

            $birthDate = ! empty(trim((string) ($cols[4] ?? ''))) ? date('Y-m-d', strtotime(trim((string) $cols[4]))) : $student->birth_date;
            $admDate = ! empty(trim((string) ($cols[12] ?? ''))) ? date('Y-m-d', strtotime(trim((string) $cols[12]))) : $student->admission_date;

            $student->update([
                'birth_place' => trim((string) ($cols[3] ?? '')) ?: $student->birth_place,
                'birth_date' => $birthDate,
                'religion' => trim((string) ($cols[5] ?? '')) ?: $student->religion,
                'living_with' => trim((string) ($cols[6] ?? '')) ?: $student->living_with,
                'child_order' => is_numeric($cols[7] ?? null) ? (int) $cols[7] : $student->child_order,
                'address' => trim((string) ($cols[8] ?? '')) ?: $student->address,
                'phone' => trim((string) ($cols[9] ?? '')) ?: $student->phone,
                'previous_school' => trim((string) ($cols[10] ?? '')) ?: $student->previous_school,
                'admission_class' => trim((string) ($cols[11] ?? '')) ?: $student->admission_class,
                'admission_date' => $admDate,
                'father_name' => trim((string) ($cols[13] ?? '')) ?: $student->father_name,
                'mother_name' => trim((string) ($cols[15] ?? '')) ?: $student->mother_name,
            ]);

            if (! empty(trim((string) ($cols[13] ?? ''))) || ! empty(trim((string) ($cols[14] ?? ''))) || ! empty(trim((string) ($cols[17] ?? '')))) {
                $father = $student->parents()->firstOrNew(['relation_type' => 'AYAH']);
                $father->fill([
                    'name' => trim((string) ($cols[13] ?? '')) ?: ($father->name ?? $student->father_name ?? 'Ayah'),
                    'occupation' => trim((string) ($cols[14] ?? '')) ?: $father->occupation,
                    'address' => trim((string) ($cols[17] ?? '')) ?: $father->address,
                ])->save();
            }

            if (! empty(trim((string) ($cols[15] ?? ''))) || ! empty(trim((string) ($cols[16] ?? ''))) || ! empty(trim((string) ($cols[17] ?? '')))) {
                $mother = $student->parents()->firstOrNew(['relation_type' => 'IBU']);
                $mother->fill([
                    'name' => trim((string) ($cols[15] ?? '')) ?: ($mother->name ?? $student->mother_name ?? 'Ibu'),
                    'occupation' => trim((string) ($cols[16] ?? '')) ?: $mother->occupation,
                    'address' => trim((string) ($cols[17] ?? '')) ?: $mother->address,
                ])->save();
            }

            if (! empty(trim((string) ($cols[18] ?? '')))) {
                $guardian = $student->parents()->firstOrNew(['relation_type' => 'WALI']);
                $guardian->fill([
                    'name' => trim((string) $cols[18]),
                    'occupation' => trim((string) ($cols[19] ?? '')) ?: $guardian->occupation,
                    'phone' => trim((string) ($cols[20] ?? '')) ?: $guardian->phone,
                ])->save();
            }

            $updated++;
        }

        return back()->with('success', "Berhasil mengimpor pelengkap data untuk {$updated} peserta didik.");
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
            $createdCourses = self::ensureDefaultCourseClasses($setting);
            $messages[] = "Berhasil menyelaraskan data Pembelajaran dari Master Data ({$createdCourses} rombel mapel baru dipetakan).";
        }

        return back()->with('success', implode(' ', $messages) ?: 'Sinkronisasi dari Master Data berhasil!');
    }

    /**
     * Sinkronisasi Mapping Kelompok Mapel dari Master Subject SIS-SMA1LE
     */
    protected function syncSubjectGroupsFromMasterHelper(): int
    {
        $subjects = Subject::where('is_active', true)->orderBy('id')->get();
        $hasCanonicalSeni = $subjects->contains(fn (Subject $s): bool => Str::lower(trim($s->name)) === 'seni dan budaya');
        $maxOrder = (int) KurnasSubjectGroup::max('order_number');
        $created = 0;

        foreach ($subjects as $sub) {
            if ($hasCanonicalSeni && Str::lower(trim($sub->name)) === 'seni budaya') {
                KurnasSubjectGroup::where('subject_id', $sub->id)->update([
                    'is_active' => false,
                    'is_transcript' => false,
                ]);

                continue;
            }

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

    /**
     * 16. Pusat Sinkronisasi Web e-Rapor SMA & Backup/Restore (.xsp/.sql)
     */
    public function backupRestoreView(EraporBridgeService $bridge): View
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403, 'Akses terbatas untuk Administrator e-Rapor.');
        }

        $setting = $this->getActiveSetting();
        $eraporWebConfig = [
            'url' => $setting->resolvedEraporWebUrl(),
            'username' => $setting->resolvedEraporWebUsername(),
            'has_password' => $setting->getDecryptedEraporWebPassword() !== '',
            'semester' => $setting->erapor_web_semester ?: 'auto',
            'resolved_semester' => $setting->resolvedEraporWebSemester(),
            'beban' => $setting->erapor_web_beban ?: 'SP',
            'last_synced_at' => $setting->erapor_web_last_synced_at,
            'last_summary' => $setting->erapor_web_last_summary,
        ];

        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();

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
            'extracurriculars' => KurnasExtracurricularScore::count(),
        ];

        return view('rapor_kurnas.backup_restore.index', compact(
            'setting',
            'eraporWebConfig',
            'classes',
            'localStats'
        ));
    }

    /**
     * Simpan Konfigurasi URL & Kredensial Web e-Rapor SMA (password terenkripsi di database).
     */
    public function updateEraporWebConfig(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $rawUrl = trim((string) $request->input('erapor_web_url', ''));
        if ($rawUrl !== '' && ! preg_match('/^https?:\/\//i', $rawUrl)) {
            $request->merge(['erapor_web_url' => 'https://'.$rawUrl]);
        }

        $validated = $request->validate([
            'erapor_web_url' => 'required|url|max:255',
            'erapor_web_username' => 'required|string|max:120',
            'erapor_web_password' => 'nullable|string|max:150',
            'erapor_web_semester' => 'nullable|string|max:20',
            'erapor_web_beban' => 'nullable|string|max:20',
        ]);

        $setting = $this->getActiveSetting();
        $setting->erapor_web_url = rtrim(trim($validated['erapor_web_url']), '/');
        $setting->erapor_web_username = trim($validated['erapor_web_username']);
        $setting->erapor_web_semester = trim((string) ($validated['erapor_web_semester'] ?? '')) ?: null;
        $setting->erapor_web_beban = trim((string) ($validated['erapor_web_beban'] ?? '')) ?: 'SP';

        if (! empty(trim((string) ($validated['erapor_web_password'] ?? '')))) {
            $setting->setEncryptedEraporWebPassword($validated['erapor_web_password']);
        }

        $setting->save();

        return back()->with('success', 'Konfigurasi dan kredensial web e-Rapor SMA berhasil disimpan secara aman.');
    }

    /**
     * Uji Koneksi & Autentikasi ke Web e-Rapor SMA tujuan.
     */
    public function testEraporWebConnection(Request $request, EraporWebSyncService $webSync): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $setting = $this->getActiveSetting();
        $result = $webSync->testConnection($setting);

        if ($result['ok']) {
            $semList = ! empty($result['semesters']) ? ' Semester tersedia: '.implode(', ', array_keys($result['semesters'])).'.' : '';
            $verTag = ! empty($result['erapor_version']) ? " [e-Rapor {$result['erapor_version']}]" : '';

            return back()
                ->with('success', $result['message']." ({$result['school_name']}, Semester {$result['selected_semester']}){$verTag}.{$semList}")
                ->with('remote_semesters', $result['semesters'] ?? []);
        }

        return back()->with('error', 'Uji koneksi gagal: '.$result['message']);
    }

    /**
     * Tarik Seluruh Data Penilaian (Mapel, Kokurikuler/P5, Ekstra, Kehadiran & Catatan Wali) dari Web e-Rapor SMA.
     */
    public function syncFromEraporWeb(Request $request, EraporWebSyncService $webSync): RedirectResponse
    {
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        $user = Auth::user();
        if (! $this->isCurriculumAdmin($user)) {
            abort(403);
        }

        $setting = $this->getActiveSetting();
        $syncOptions = $this->resolveWebSyncOptions($request, $setting);

        try {
            $summary = $webSync->syncFromWeb($setting, $syncOptions);

            return back()
                ->with('success', $this->formatWebSyncSuccessMessage($summary))
                ->with('web_sync_summary', $summary);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyinkronkan data dari Web e-Rapor: '.$e->getMessage());
        }
    }

    /**
     * Tahap 1 Sinkronisasi Bertahap AJAX (Anti-504 Gateway Time-out):
     * Autentikasi, sinkronisasi global, dan mengembalikan daftar kelas e-Rapor.
     */
    public function prepareWebSync(Request $request, EraporWebSyncService $webSync): JsonResponse
    {
        if (! $this->isCurriculumAdmin(Auth::user())) {
            abort(403);
        }

        $setting = $this->getActiveSetting();
        $syncOptions = $this->resolveWebSyncOptions($request, $setting);

        try {
            $result = $webSync->prepareChunkedWebSync($setting, $syncOptions);

            if (($result['mode'] ?? '') === 'completed' && ! empty($result['summary'])) {
                $summary = (array) $result['summary'];
                session()->flash('success', $this->formatWebSyncSuccessMessage($summary));
                session()->flash('web_sync_summary', $summary);
                $result['redirect'] = route('rapor_kurnas.backup_restore');
            }

            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal memulai sinkronisasi Web e-Rapor: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * Tahap 2 Sinkronisasi Bertahap AJAX: proses 1 atau beberapa kelas e-Rapor per permintaan.
     */
    public function processWebSyncChunk(Request $request, EraporWebSyncService $webSync): JsonResponse
    {
        if (! $this->isCurriculumAdmin(Auth::user())) {
            abort(403);
        }

        $validated = $request->validate([
            'sync_token' => 'required|string|size:32',
            'kelas_uuids' => 'required|array|min:1|max:5',
            'kelas_uuids.*' => 'required|string|max:120',
        ]);

        $setting = $this->getActiveSetting();

        try {
            $result = $webSync->processChunkedWebSyncBatch(
                $setting,
                $validated['sync_token'],
                $validated['kelas_uuids']
            );

            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal memproses kelas dari Web e-Rapor: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * Tahap 3 Sinkronisasi Bertahap AJAX: selesaikan sinkronisasi, rapikan TP, dan flash ringkasan akhir.
     */
    public function finalizeWebSync(Request $request, EraporWebSyncService $webSync): JsonResponse
    {
        if (! $this->isCurriculumAdmin(Auth::user())) {
            abort(403);
        }

        $validated = $request->validate([
            'sync_token' => 'required|string|size:32',
        ]);

        $setting = $this->getActiveSetting();

        try {
            $summary = $webSync->finalizeChunkedWebSync($setting, $validated['sync_token']);
            $msg = $this->formatWebSyncSuccessMessage($summary);
            session()->flash('success', $msg);
            session()->flash('web_sync_summary', $summary);

            return response()->json([
                'ok' => true,
                'message' => $msg,
                'summary' => $summary,
                'redirect' => route('rapor_kurnas.backup_restore'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal menyelesaikan sinkronisasi Web e-Rapor: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolveWebSyncOptions(Request $request, KurnasSetting $setting): array
    {
        $validated = $request->validate([
            'remote_semester' => 'nullable|string|max:20',
            'school_class_id' => 'nullable|exists:school_classes,id',
            'sync_scores' => 'nullable|boolean',
            'sync_learning_goals' => 'nullable|boolean',
            'sync_cocurricular' => 'nullable|boolean',
            'sync_extracurriculars' => 'nullable|boolean',
            'sync_homeroom' => 'nullable|boolean',
            'sync_student_names' => 'nullable|boolean',
        ]);

        return [
            'remote_semester' => $validated['remote_semester'] ?? $setting->resolvedEraporWebSemester(),
            'school_class_id' => $validated['school_class_id'] ?? null,
            'sync_scores' => $request->has('sync_all') || $request->boolean('sync_scores', true),
            'sync_learning_goals' => $request->has('sync_all') || $request->boolean('sync_learning_goals', true),
            'sync_cocurricular' => $request->has('sync_all') || $request->boolean('sync_cocurricular', true),
            'sync_extracurriculars' => $request->has('sync_all') || $request->boolean('sync_extracurriculars', true),
            'sync_homeroom' => $request->has('sync_all') || $request->boolean('sync_homeroom', true),
            'sync_student_names' => $request->has('sync_all') || $request->boolean('sync_student_names', true),
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    protected function formatWebSyncSuccessMessage(array $summary): string
    {
        return "Sinkronisasi Web e-Rapor ({$summary['remote_url']} | Sem {$summary['remote_semester']}) berhasil! "
            ."Siswa cocok: {$summary['matched_students']}, Nama Siswa Diperbaiki: {$summary['student_names_updated']}, "
            ."TP: {$summary['learning_goals_synced']}, Nilai Mapel: {$summary['scores_synced']}, "
            ."Deskripsi Mapel: {$summary['descriptions_synced']}, Kegiatan Kokurikuler: {$summary['cocurricular_projects_synced']}, "
            ."Nilai Kokurikuler/P5: {$summary['cocurricular_scores_synced']}, Ekstra: {$summary['extracurriculars_synced']}, "
            ."Kehadiran & Catatan Wali: {$summary['homeroom_synced']}.";
    }

    /**
     * Direct Sync 1-Klik dialihkan penuh ke Web e-Rapor SMA (https://erapor.sman1lengkong.school).
     */
    public function directSyncFromErapor(Request $request, EraporWebSyncService $webSync): RedirectResponse
    {
        $request->merge(['sync_all' => true]);

        return $this->syncFromEraporWeb($request, $webSync);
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
}
