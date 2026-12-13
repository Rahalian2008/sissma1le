<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\CurriculumTimetable;
use App\Models\CurriculumTimetableAllocation;
use App\Models\CurriculumTimetableEntry;
use App\Models\CurriculumTimetablePeriod;
use App\Models\ParentGuardian;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\SchoolIdentity;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CurriculumTimetableService;
use App\Support\RolePermissionMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CurriculumTimetableController extends Controller
{
    public function __construct(
        protected CurriculumTimetableService $service
    ) {}

    protected function canManage(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum();
    }

    protected function canView(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $this->canManage($u)
            || RolePermissionMatrix::canAccess($u, 'curriculum_schedules', $u->active_role)
            || $u->isKepalaSekolah()
            || $u->isTeacher()
            || $u->isHomeroom()
            || $u->isStudent()
            || $u->isParent()
            || (bool) $u->teacher;
    }

    /**
     * Tentukan kapasitas tampilan Jadwal KBM berdasarkan role aktif pengguna:
     * - manager: Super Admin / Admin / Wakasek Kurikulum (kelola & terbitkan)
     * - teacher: Guru / Wali Kelas / Guru Piket / Pembina Ekskul (jadwal mengajar & matriks)
     * - staff_observer: Kepsek / Pengawas / TU / BK / Kesiswaan / Sarpras / Humas / Staff (monitoring sekolah)
     * - student: Siswa (hanya jadwal KBM kelas sendiri versi terpublikasi)
     * - parent: Orang Tua (hanya jadwal KBM kelas putra/putri versi terpublikasi)
     */
    protected function resolveRoleCapacity(?User $user = null): string
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return 'staff_observer';
        }

        $active = strtolower(trim((string) ($u->active_role ?? '')));

        if ($active !== '' && $active !== 'all_roles') {
            if (in_array($active, ['super_admin', 'admin', 'wakasek_kurikulum'], true) && $this->canManage($u)) {
                return 'manager';
            }
            if ($active === 'siswa') {
                return 'student';
            }
            if ($active === 'orang_tua') {
                return 'parent';
            }
            if (in_array($active, ['guru', 'wali_kelas', 'guru_piket', 'pembina_ekstra'], true)) {
                return 'teacher';
            }

            return 'staff_observer';
        }

        if ($this->canManage($u)) {
            return 'manager';
        }
        if ($u->isStudent()) {
            return 'student';
        }
        if ($u->isParent() && ! $u->hasAnyRole(['kepala_sekolah', 'pengawas_pembina', 'guru', 'wali_kelas', 'tu', 'staff', 'bk', 'kesiswaan', 'wakasek_kesiswaan', 'wakasek_sarpras', 'wakasek_humas'])) {
            return 'parent';
        }
        if ($u->isTeacher() || $u->isHomeroom() || (bool) $u->teacher) {
            return 'teacher';
        }

        return 'staff_observer';
    }

    /**
     * Kumpulan student & class_id yang boleh dilihat ketika kapasitas role adalah student/parent.
     *
     * @return array{students: Collection<int, Student>, class_ids: array<int, int>}
     */
    protected function resolveScopedStudentContext(User $user, string $roleCapacity): array
    {
        $students = collect();

        if ($roleCapacity === 'student') {
            $student = $user->student()->with('schoolClass')->first()
                ?? Student::with('schoolClass')->where('user_id', $user->id)->first();
            if ($student) {
                $students = collect([$student]);
            }
        } elseif ($roleCapacity === 'parent') {
            $parentStudentIds = ParentGuardian::where('user_id', $user->id)->pluck('student_id')->filter()->all();
            if (! empty($parentStudentIds)) {
                $students = Student::with('schoolClass')
                    ->whereIn('id', $parentStudentIds)
                    ->orderBy('name')
                    ->get();
            }
        }

        $classIds = $students->pluck('class_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return [
            'students' => $students,
            'class_ids' => $classIds,
        ];
    }

    protected function roleCapacityLabel(string $roleCapacity): string
    {
        return match ($roleCapacity) {
            'manager' => 'Pengelola Kurikulum (Susun, Generate Anti-Bentrok, Publikasikan ke LMS & Bel)',
            'teacher' => 'Pendidik & Wali Kelas (Jadwal Mengajar Pribadi & Jadwal Kelas)',
            'student' => 'Siswa (Jadwal KBM Resmi Kelas Sendiri)',
            'parent' => 'Orang Tua / Wali (Pemantau Jadwal KBM Kelas Putra/Putri)',
            default => 'Pimpinan, Pengawas & Staf Sekolah (Monitoring Jadwal KBM Sekolah)',
        };
    }

    protected function requireManager(): void
    {
        if (! $this->canManage()) {
            abort(403, 'Pengaturan dan penyusunan jadwal pembelajaran hanya diizinkan bagi Wakasek Kurikulum dan Administrator.');
        }
    }

    protected function requireViewer(): void
    {
        if (! $this->canView()) {
            abort(403, 'Akses jadwal pembelajaran khusus untuk warga sekolah terdaftar.');
        }
    }

    /**
     * Halaman Utama Aplikasi Jadwal Pembelajaran (Jadwal KBM) disesuaikan per kapasitas role.
     */
    public function index(Request $request): View
    {
        $this->requireViewer();
        $user = Auth::user();
        $roleCapacity = $this->resolveRoleCapacity($user);
        $canManage = $roleCapacity === 'manager';
        $isScopedLearnerView = in_array($roleCapacity, ['student', 'parent'], true);
        $roleCapacityLabel = $this->roleCapacityLabel($roleCapacity);

        $academicYears = AcademicYear::orderByDesc('is_active')->orderByDesc('id')->get();
        $activeYear = AcademicYear::where('is_active', true)->first() ?? $academicYears->first();

        $timetablesQuery = CurriculumTimetable::with('academicYear')
            ->orderByDesc('is_active')
            ->orderByDesc('id');
        if ($isScopedLearnerView) {
            $timetablesQuery->where('is_active', true);
        }
        $timetables = $timetablesQuery->get();

        if ($timetables->isEmpty() && $activeYear && $canManage) {
            $defaultTimetable = CurriculumTimetable::create([
                'name' => 'Jadwal KBM Utama '.($activeYear->name ?? ''),
                'academic_year_id' => $activeYear->id,
                'semester' => '1',
                'preset_key' => 'sman1_47jp',
                'status' => 'draft',
                'is_active' => false,
                'created_by' => $user?->id,
            ]);
            $this->service->seedPresetPeriods($defaultTimetable, 'sman1_47jp');
            $timetables = CurriculumTimetable::with('academicYear')->orderByDesc('id')->get();
        }

        $selectedId = (int) $request->query('timetable_id', $timetables->first()?->id ?? 0);
        $timetable = $timetables->firstWhere('id', $selectedId) ?? $timetables->first();

        $myTeacher = ! $isScopedLearnerView ? $user?->teacher : null;

        $defaultTab = match ($roleCapacity) {
            'manager' => ! $timetable || ! $timetable->allocations()->exists()
                ? 'allocations'
                : (! $timetable->periods()->exists() ? 'periods' : 'matrix'),
            'teacher' => 'my_schedule',
            default => 'matrix',
        };

        $activeTab = (string) $request->query('tab', $defaultTab);
        if ($isScopedLearnerView) {
            $activeTab = 'matrix';
        } elseif (! $canManage && ! in_array($activeTab, ['matrix', 'my_schedule'], true)) {
            $activeTab = $myTeacher ? 'my_schedule' : 'matrix';
        } elseif ($activeTab === 'my_schedule' && ! $myTeacher && ! $canManage) {
            $activeTab = 'matrix';
        }

        $periods = $timetable
            ? $timetable->periods()->orderBy('sort_order')->get()
            : collect();
        $days = CurriculumTimetablePeriod::DAYS_ORDER;
        $periodsByDay = $periods->groupBy('day')->filter(fn ($items): bool => $items->isNotEmpty());
        if ($periodsByDay->isEmpty()) {
            $periodsByDay = collect(['Senin' => collect(), 'Selasa' => collect(), 'Rabu' => collect(), 'Kamis' => collect(), 'Jumat' => collect()]);
        } else {
            $ordered = collect();
            foreach ($days as $d) {
                if ($periodsByDay->has($d)) {
                    $ordered->put($d, $periodsByDay->get($d));
                }
            }
            $periodsByDay = $ordered;
        }

        $totalWeeklyKbmSlots = $periods->where('is_kbm_slot', true)->count();

        $scopedContext = $isScopedLearnerView && $user
            ? $this->resolveScopedStudentContext($user, $roleCapacity)
            : ['students' => collect(), 'class_ids' => []];
        $scopedStudents = $scopedContext['students'];
        $scopedClassIds = $scopedContext['class_ids'];

        $allocations = ($timetable && ! $isScopedLearnerView)
            ? $timetable->allocations()->with(['schoolClass', 'subject', 'teacher', 'room'])->orderBy('school_class_id')->orderBy('subject_id')->get()
            : collect();

        $entriesQuery = $timetable
            ? $timetable->entries()->with(['schoolClass', 'subject', 'teacher', 'room', 'period'])
            : null;
        if ($entriesQuery && $isScopedLearnerView) {
            $entriesQuery->whereIn('school_class_id', ! empty($scopedClassIds) ? $scopedClassIds : [-1]);
        }
        $entries = $entriesQuery ? $entriesQuery->get() : collect();

        $conflictAudit = ($timetable && ! $isScopedLearnerView)
            ? $this->service->auditConflicts($timetable)
            : ['total_conflicts' => 0, 'teacher_conflicts' => [], 'class_conflicts' => [], 'room_conflicts' => []];

        $classes = $isScopedLearnerView
            ? SchoolClass::whereIn('id', ! empty($scopedClassIds) ? $scopedClassIds : [-1])->orderBy('grade')->orderBy('name')->get()
            : SchoolClass::orderBy('grade')->orderBy('name')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        if ($subjects->isEmpty()) {
            $subjects = Subject::orderBy('name')->get();
        }
        $teachers = ! $isScopedLearnerView ? Teacher::where('is_active', true)->orderBy('name')->get() : collect();
        $rooms = ! $isScopedLearnerView ? Room::orderBy('name')->get() : collect();

        // Data khusus tampilan matriks per kelas / per guru / master harian
        $matrixMode = $isScopedLearnerView ? 'class' : (string) $request->query('matrix_mode', 'class');
        if (! in_array($matrixMode, ['class', 'teacher', 'master'], true)) {
            $matrixMode = 'class';
        }
        $requestedClassId = (int) $request->query('class_id', 0);
        if ($isScopedLearnerView) {
            $selectedClassId = in_array($requestedClassId, $scopedClassIds, true)
                ? $requestedClassId
                : ($classes->first()?->id ?? 0);
        } else {
            $defaultTeacherHomeroomClassId = $myTeacher
                ? (int) (SchoolClass::where('homeroom_teacher_id', $myTeacher->id)->value('id') ?? 0)
                : 0;
            $selectedClassId = $requestedClassId > 0
                ? $requestedClassId
                : ($defaultTeacherHomeroomClassId > 0 ? $defaultTeacherHomeroomClassId : ($classes->first()?->id ?? 0));
        }
        $selectedTeacherId = ! $isScopedLearnerView
            ? (int) $request->query('teacher_id', $myTeacher?->id ?? $teachers->first()?->id ?? 0)
            : 0;

        $classEntriesGrid = [];
        foreach ($entries->where('school_class_id', $selectedClassId) as $e) {
            $classEntriesGrid[$e->day][(int) $e->period_number] = $e;
        }

        $teacherEntriesGrid = [];
        if (! $isScopedLearnerView && $selectedTeacherId > 0) {
            foreach ($entries->where('teacher_id', $selectedTeacherId) as $e) {
                $teacherEntriesGrid[$e->day][(int) $e->period_number] = $e;
            }
        }

        // Statistik Beban Guru & Kesiapan Kelas
        $teacherLoads = [];
        foreach ($allocations->groupBy('teacher_id') as $tId => $items) {
            $teacherLoads[$tId] = [
                'teacher' => $items->first()?->teacher,
                'target_jp' => (int) $items->sum('weekly_jp'),
                'scheduled_jp' => $entries->where('teacher_id', $tId)->count(),
                'classes_count' => $items->pluck('school_class_id')->unique()->count(),
                'subjects_summary' => $items->groupBy('subject_id')->map(function ($subItems): string {
                    $subName = $subItems->first()?->subject?->name ?? '-';
                    $classNames = $subItems->map(fn ($i): string => $i->schoolClass?->name ?? '-')->implode(', ');
                    $jpTotal = (int) $subItems->sum('weekly_jp');

                    return "{$subName} ({$classNames}: {$jpTotal} JP)";
                })->values()->all(),
            ];
        }

        $subjectDefaultJp = [];
        foreach ($subjects as $sub) {
            $subjectDefaultJp[$sub->id] = [
                'x' => CurriculumTimetableService::recommendedWeeklyJp($sub, 'X'),
                'xi' => CurriculumTimetableService::recommendedWeeklyJp($sub, 'XI'),
            ];
        }

        $classLoads = [];
        foreach ($classes as $cls) {
            $clsAllocs = $allocations->where('school_class_id', $cls->id);
            $targetJp = (int) $clsAllocs->sum('weekly_jp');
            $classLoads[$cls->id] = [
                'target_jp' => $targetJp,
                'scheduled_jp' => $entries->where('school_class_id', $cls->id)->count(),
                'over_capacity' => $totalWeeklyKbmSlots > 0 && $targetJp > $totalWeeklyKbmSlots,
            ];
        }

        $myEntries = $myTeacher
            ? $entries->where('teacher_id', $myTeacher->id)->sortBy('start_time')
            : collect();
        $canExportCsv = ! $isScopedLearnerView;
        $canViewTeacherMatrix = ! $isScopedLearnerView;
        $showMyScheduleTab = $myTeacher !== null && ! $isScopedLearnerView;

        $kbmSlotsGrid = [];
        foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $dayName) {
            $dayKbm = $periodsByDay->get($dayName, collect())
                ->where('is_kbm_slot', true)
                ->sortBy('period_number')
                ->values();

            if ($dayKbm->isNotEmpty()) {
                $kbmSlotsGrid[$dayName] = $dayKbm->map(fn ($p): array => [
                    'period_number' => (int) $p->period_number,
                    'start_time' => (string) $p->start_time,
                    'end_time' => (string) $p->end_time,
                ])->all();
            } else {
                $fallbackCount = $dayName === 'Jumat' ? 8 : 10;
                $kbmSlotsGrid[$dayName] = collect(range(1, $fallbackCount))
                    ->map(fn (int $n): array => [
                        'period_number' => $n,
                        'start_time' => '',
                        'end_time' => '',
                    ])
                    ->all();
            }
        }

        return view('curriculum_schedules.index', compact(
            'canManage',
            'roleCapacity',
            'roleCapacityLabel',
            'isScopedLearnerView',
            'scopedStudents',
            'canExportCsv',
            'canViewTeacherMatrix',
            'showMyScheduleTab',
            'academicYears',
            'activeYear',
            'timetables',
            'timetable',
            'activeTab',
            'periods',
            'periodsByDay',
            'totalWeeklyKbmSlots',
            'kbmSlotsGrid',
            'allocations',
            'entries',
            'conflictAudit',
            'classes',
            'subjects',
            'teachers',
            'rooms',
            'matrixMode',
            'selectedClassId',
            'selectedTeacherId',
            'classEntriesGrid',
            'teacherEntriesGrid',
            'teacherLoads',
            'classLoads',
            'subjectDefaultJp',
            'myTeacher',
            'myEntries'
        ));
    }

    public function storeTimetable(Request $request): RedirectResponse
    {
        $this->requireManager();

        $validated = $request->validate([
            'name' => 'required|string|max:180',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester' => 'required|in:1,2',
            'preset_key' => 'required|in:sman1_47jp,permendikdasmen_45jp,custom',
            'copy_from_timetable_id' => 'nullable|exists:curriculum_timetables,id',
            'notes' => 'nullable|string',
        ]);

        $timetable = CurriculumTimetable::create([
            'name' => trim($validated['name']),
            'academic_year_id' => (int) $validated['academic_year_id'],
            'semester' => $validated['semester'],
            'preset_key' => $validated['preset_key'],
            'status' => 'draft',
            'is_active' => false,
            'notes' => $validated['notes'] ?? null,
            'created_by' => Auth::id(),
        ]);

        if ($validated['preset_key'] !== 'custom') {
            $this->service->seedPresetPeriods($timetable, $validated['preset_key']);
        }

        if (! empty($validated['copy_from_timetable_id'])) {
            $source = CurriculumTimetable::find((int) $validated['copy_from_timetable_id']);
            if ($source) {
                $this->service->copyAllocationsFromTimetable($timetable, $source);
            }
        }

        AuditLog::log('TIMETABLE_CREATED', 'CurriculumTimetable', $timetable->id);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
            ->with('success', "Draf jadwal '{$timetable->name}' berhasil dibuat. Langkah 1: susun Beban Jam Pelajaran Guru (Nama Guru, Mapel, & Kelas).");
    }

    public function destroyTimetable(CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $name = $timetable->name;
        $timetable->delete();

        return redirect()
            ->route('curriculum_schedules.index')
            ->with('success', "Jadwal '{$name}' berhasil dihapus.");
    }

    public function applyPeriodPreset(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $validated = $request->validate([
            'preset_key' => 'required|in:sman1_47jp,permendikdasmen_45jp',
        ]);

        $count = $this->service->seedPresetPeriods($timetable, $validated['preset_key']);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods'])
            ->with('success', "Struktur jam pelajaran berhasil dimuat menggunakan preset ({$count} slot/minggu).");
    }

    public function storePeriod(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $validated = $request->validate([
            'day' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'slot_type' => 'required|in:lesson,ceremony,habit,break,ishoma,friday_prayer,extracurricular,blocked',
            'label' => 'required|string|max:120',
            'start_time' => 'required|regex:/^\d{2}:\d{2}$/',
            'end_time' => 'required|regex:/^\d{2}:\d{2}$/',
            'sound_type' => 'nullable|in:chime,murottal,voice,siren,song',
            'bell_title' => 'nullable|string|max:255',
            'voice_text' => 'nullable|string|max:500',
        ]);

        if ($validated['end_time'] <= $validated['start_time']) {
            return back()->with('error', 'Jam selesai harus lebih besar dari jam mulai.');
        }

        $isKbm = $validated['slot_type'] === 'lesson';
        $maxSort = (int) $timetable->periods()->where('day', $validated['day'])->max('sort_order');

        $timetable->periods()->create([
            'day' => $validated['day'],
            'slot_type' => $validated['slot_type'],
            'label' => trim($validated['label']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'sort_order' => $maxSort + 1,
            'is_kbm_slot' => $isKbm,
            'sound_type' => $validated['sound_type'] ?? 'chime',
            'bell_title' => $validated['bell_title'] ?? null,
            'voice_text' => $validated['voice_text'] ?? null,
        ]);

        $this->renumberDayPeriods($timetable, $validated['day']);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods'])
            ->with('success', "Slot waktu {$validated['day']} ({$validated['start_time']}-{$validated['end_time']}) berhasil ditambahkan.");
    }

    public function updatePeriod(Request $request, CurriculumTimetable $timetable, CurriculumTimetablePeriod $period): RedirectResponse
    {
        $this->requireManager();
        if ((int) $period->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $validated = $request->validate([
            'slot_type' => 'required|in:lesson,ceremony,habit,break,ishoma,friday_prayer,extracurricular,blocked',
            'label' => 'required|string|max:120',
            'start_time' => 'required|regex:/^\d{2}:\d{2}$/',
            'end_time' => 'required|regex:/^\d{2}:\d{2}$/',
            'sound_type' => 'nullable|in:chime,murottal,voice,siren,song',
        ]);

        if ($validated['end_time'] <= $validated['start_time']) {
            return back()->with('error', 'Jam selesai harus lebih besar dari jam mulai.');
        }

        $isKbm = $validated['slot_type'] === 'lesson';
        $period->update([
            'slot_type' => $validated['slot_type'],
            'label' => trim($validated['label']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'is_kbm_slot' => $isKbm,
            'sound_type' => $validated['sound_type'] ?? $period->sound_type,
        ]);

        // Perbarui waktu entri yang menempel di period ini secara otomatis
        CurriculumTimetableEntry::where('period_id', $period->id)->update([
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
        ]);

        $this->renumberDayPeriods($timetable, $period->day);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods'])
            ->with('success', "Jam {$period->day} ({$period->label}) berhasil diperbarui.");
    }

    public function destroyPeriod(CurriculumTimetable $timetable, CurriculumTimetablePeriod $period): RedirectResponse
    {
        $this->requireManager();
        if ((int) $period->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $day = $period->day;
        $period->delete();
        $this->renumberDayPeriods($timetable, $day);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods'])
            ->with('success', "Slot jam pada hari {$day} berhasil dihapus.");
    }

    public function syncAllocationsFromMaster(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $res = $this->service->syncAllocationsFromCourseClasses($timetable, $request->boolean('use_standard_jp', true));

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
            ->with('success', "Sinkronisasi beban ajar dari Master Data/LMS selesai: {$res['created']} baru, {$res['updated']} ditautkan.");
    }

    public function storeAllocation(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'subject_id' => 'required|exists:subjects,id',
            'school_class_id' => 'required_without:school_class_ids|nullable|exists:school_classes,id',
            'school_class_ids' => 'required_without:school_class_id|nullable|array|min:1',
            'school_class_ids.*' => 'exists:school_classes,id',
            'room_id' => 'nullable|exists:rooms,id',
            'weekly_jp' => 'required|integer|min:1|max:20',
            'max_jp_per_day' => 'nullable|integer|min:1|max:8',
            'block_pattern_text' => 'nullable|string|max:50',
            'blocked_days' => 'nullable|array',
            'blocked_slots' => 'nullable|array',
            'blocked_slots.*' => 'nullable|string|max:50',
            'blocked_time_days' => 'nullable|array',
            'blocked_time_starts' => 'nullable|array',
            'blocked_time_ends' => 'nullable|array',
            'preferred_days' => 'nullable|array',
            'requires_contiguous' => 'nullable|boolean',
        ]);

        $targetClassIds = collect($validated['school_class_ids'] ?? [])
            ->when(! empty($validated['school_class_id']), fn ($col) => $col->push((int) $validated['school_class_id']))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $weeklyJp = (int) $validated['weekly_jp'];
        $maxPerDay = (int) ($validated['max_jp_per_day'] ?: ($weeklyJp === 4 ? 2 : ($weeklyJp === 5 ? 3 : min(3, $weeklyJp))));
        $pattern = $this->parsePattern($validated['block_pattern_text'] ?? null);
        $blockedSlots = $this->extractBlockedSlots($request);

        foreach ($targetClassIds as $classId) {
            CurriculumTimetableAllocation::updateOrCreate(
                [
                    'timetable_id' => $timetable->id,
                    'school_class_id' => $classId,
                    'subject_id' => (int) $validated['subject_id'],
                    'teacher_id' => (int) $validated['teacher_id'],
                ],
                [
                    'room_id' => $validated['room_id'] ?? null,
                    'weekly_jp' => $weeklyJp,
                    'max_jp_per_day' => $maxPerDay,
                    'block_pattern' => $pattern,
                    'blocked_slots' => $blockedSlots,
                    'preferred_days' => $validated['preferred_days'] ?? null,
                    'requires_contiguous' => $request->boolean('requires_contiguous', true),
                ]
            );
        }

        $countClasses = count($targetClassIds);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
            ->with('success', "Beban jam pelajaran guru untuk {$countClasses} kelas berhasil disimpan.");
    }

    public function updateAllocation(Request $request, CurriculumTimetable $timetable, CurriculumTimetableAllocation $allocation): RedirectResponse
    {
        $this->requireManager();
        if ((int) $allocation->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'room_id' => 'nullable|exists:rooms,id',
            'weekly_jp' => 'required|integer|min:1|max:20',
            'max_jp_per_day' => 'required|integer|min:1|max:8',
            'block_pattern_text' => 'nullable|string|max:50',
            'blocked_days' => 'nullable|array',
            'blocked_slots' => 'nullable|array',
            'blocked_time_days' => 'nullable|array',
            'blocked_time_starts' => 'nullable|array',
            'blocked_time_ends' => 'nullable|array',
            'requires_contiguous' => 'nullable|boolean',
        ]);

        $payload = [
            'teacher_id' => (int) $validated['teacher_id'],
            'room_id' => $validated['room_id'] ?? null,
            'weekly_jp' => (int) $validated['weekly_jp'],
            'max_jp_per_day' => (int) $validated['max_jp_per_day'],
            'block_pattern' => $this->parsePattern($validated['block_pattern_text'] ?? null),
            'requires_contiguous' => $request->boolean('requires_contiguous', true),
        ];

        if ($request->boolean('update_blocked_rules', false)) {
            $payload['blocked_slots'] = $this->extractBlockedSlots($request);
        }

        $allocation->update($payload);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
            ->with('success', 'Aturan beban mengajar berhasil diperbarui.');
    }

    /**
     * Perbarui aturan hari dan jam berhalangan untuk 1 alokasi atau seluruh beban mengajar guru terkait.
     */
    public function updateAllocationBlockedSlots(
        Request $request,
        CurriculumTimetable $timetable,
        CurriculumTimetableAllocation $allocation
    ): RedirectResponse {
        $this->requireManager();
        if ((int) $allocation->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $request->validate([
            'blocked_days' => 'nullable|array',
            'blocked_slots' => 'nullable|array',
            'blocked_slots.*' => 'nullable|string|max:50',
            'blocked_time_days' => 'nullable|array',
            'blocked_time_starts' => 'nullable|array',
            'blocked_time_ends' => 'nullable|array',
            'apply_to_teacher' => 'nullable|boolean',
        ]);

        $blockedSlots = $this->extractBlockedSlots($request);

        if ($request->boolean('apply_to_teacher')) {
            $teacherAllocations = CurriculumTimetableAllocation::where('timetable_id', $timetable->id)
                ->where('teacher_id', $allocation->teacher_id)
                ->get();

            foreach ($teacherAllocations as $item) {
                $item->update(['blocked_slots' => $blockedSlots]);
            }

            $affected = $teacherAllocations->count();
            $teacherName = $allocation->teacher?->name ?? 'Guru';

            return redirect()
                ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
                ->with('success', "Hari & jam berhalangan {$teacherName} berhasil diperbarui pada {$affected} alokasi kelas.");
        }

        $allocation->update(['blocked_slots' => $blockedSlots]);

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
            ->with('success', 'Hari & jam berhalangan berhasil diperbarui.');
    }

    public function destroyAllocation(CurriculumTimetable $timetable, CurriculumTimetableAllocation $allocation): RedirectResponse
    {
        $this->requireManager();
        if ((int) $allocation->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $allocation->delete();

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations'])
            ->with('success', 'Alokasi beban mapel berhasil dihapus.');
    }

    /**
     * Eksekusi Engine Auto-Generate Jadwal Anti-Bentrok.
     */
    public function generate(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $preserveLocked = $request->boolean('preserve_locked', true);
        $summary = $this->service->generateTimetable($timetable, $preserveLocked);
        AuditLog::log('TIMETABLE_GENERATED', 'CurriculumTimetable', $timetable->id, null, [
            'placed_jp' => $summary['placed_jp'],
            'target_jp' => $summary['target_jp'],
            'unplaced' => count($summary['unplaced_blocks']),
            'conflicts' => $summary['conflicts_count'],
        ]);

        $unplacedCount = count($summary['unplaced_blocks']);
        if ($unplacedCount > 0) {
            return redirect()
                ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'matrix'])
                ->with('error', "Jadwal tersusun {$summary['placed_jp']}/{$summary['target_jp']} JP (0 bentrok), namun {$unplacedCount} blok pertemuan belum muat akibat kapasitas jam kelas/guru penuh.")
                ->with('unplaced_blocks', $summary['unplaced_blocks']);
        }

        return redirect()
            ->route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'matrix'])
            ->with('success', "Berhasil men-generate jadwal anti-bentrok sempurna: {$summary['placed_jp']}/{$summary['target_jp']} JP terjadwal dengan 0 bentrok!");
    }

    /**
     * Tambah 1 sesi jadwal secara manual dengan penjaga anti-bentrok ketat.
     */
    public function placeEntry(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $validated = $request->validate([
            'period_id' => 'required|exists:curriculum_timetable_periods,id',
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:teachers,id',
            'room_id' => 'nullable|exists:rooms,id',
            'is_locked' => 'nullable|boolean',
        ]);

        $period = CurriculumTimetablePeriod::findOrFail($validated['period_id']);
        if ((int) $period->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $conflicts = $this->service->detectConflictsForPlacement(
            $timetable,
            $period,
            (int) $validated['school_class_id'],
            (int) $validated['teacher_id'],
            ! empty($validated['room_id']) ? (int) $validated['room_id'] : null,
            null,
            (int) $validated['subject_id']
        );

        if (! empty($conflicts)) {
            return back()->with('error', implode(' ', $conflicts));
        }

        $alloc = CurriculumTimetableAllocation::where([
            'timetable_id' => $timetable->id,
            'school_class_id' => (int) $validated['school_class_id'],
            'subject_id' => (int) $validated['subject_id'],
            'teacher_id' => (int) $validated['teacher_id'],
        ])->first();

        CurriculumTimetableEntry::create([
            'timetable_id' => $timetable->id,
            'allocation_id' => $alloc?->id,
            'period_id' => $period->id,
            'school_class_id' => (int) $validated['school_class_id'],
            'subject_id' => (int) $validated['subject_id'],
            'teacher_id' => (int) $validated['teacher_id'],
            'room_id' => $validated['room_id'] ?? null,
            'day' => $period->day,
            'period_number' => $period->period_number,
            'start_time' => $period->start_time,
            'end_time' => $period->end_time,
            'is_locked' => $request->boolean('is_locked', false),
        ]);

        return back()->with('success', "Jadwal berhasil ditempatkan pada {$period->day} Jam Ke-{$period->period_number} (0 bentrok).");
    }

    /**
     * Pindahkan atau Tukar Aman (Safe Swap) 1 sel jadwal pada Matriks.
     */
    public function moveEntry(Request $request, CurriculumTimetable $timetable, CurriculumTimetableEntry $entry): RedirectResponse|JsonResponse
    {
        $this->requireManager();
        if ((int) $entry->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $validated = $request->validate([
            'target_period_id' => 'required|exists:curriculum_timetable_periods,id',
            'allow_swap' => 'nullable|boolean',
        ]);

        $targetPeriod = CurriculumTimetablePeriod::findOrFail($validated['target_period_id']);
        if ((int) $targetPeriod->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $result = $this->service->moveOrSwapEntry($entry, $targetPeriod, $request->boolean('allow_swap', true));

        if ($request->wantsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function toggleLockEntry(CurriculumTimetable $timetable, CurriculumTimetableEntry $entry): RedirectResponse
    {
        $this->requireManager();
        if ((int) $entry->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $entry->update(['is_locked' => ! $entry->is_locked]);

        return back()->with('success', $entry->is_locked ? 'Slot jadwal dikunci (tetap dipertahankan saat generate ulang).' : 'Kunci slot jadwal dibuka.');
    }

    public function destroyEntry(CurriculumTimetable $timetable, CurriculumTimetableEntry $entry): RedirectResponse
    {
        $this->requireManager();
        if ((int) $entry->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $entry->delete();

        return back()->with('success', 'Slot pelajaran berhasil dikosongkan.');
    }

    /**
     * Aktifkan Jadwal sebagai Sumber Resmi & Sinkronkan Langsung ke LMS dan/atau Bel Sekolah.
     */
    public function publishAndSync(Request $request, CurriculumTimetable $timetable): RedirectResponse
    {
        $this->requireManager();

        $audit = $this->service->auditConflicts($timetable);
        if ($audit['total_conflicts'] > 0) {
            return back()->with('error', 'Tidak dapat memublikasikan jadwal yang masih memiliki bentrok!');
        }

        $syncLms = $request->boolean('sync_lms', true);
        $syncBells = $request->boolean('sync_bells', true);

        try {
            $res = $this->service->publishAndSyncAll($timetable, $syncLms, $syncBells);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLog::log('TIMETABLE_PUBLISHED_AND_SYNCED', 'CurriculumTimetable', $timetable->id, null, $res);

        $parts = ["Jadwal '{$timetable->name}' ditetapkan sebagai Jadwal Aktif Resmi."];
        if ($syncLms) {
            $parts[] = "{$res['lms_synced']} kelas pembelajaran LMS diperbarui otomatis.";
        }
        if ($syncBells) {
            $parts[] = "{$res['bells_synced']} jadwal Bel Sekolah diperbarui otomatis.";
        }

        return back()->with('success', implode(' ', $parts));
    }

    /**
     * Endpoint JSON untuk Form Pembuatan Kelas LMS agar menarik jadwal resmi dari Kurikulum.
     */
    public function lmsRecommendedJson(Request $request): JsonResponse
    {
        $this->requireViewer();

        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'class_id' => 'required|exists:school_classes,id',
        ]);

        $rec = $this->service->getRecommendedLmsSchedule(
            (int) $validated['subject_id'],
            (int) $validated['class_id']
        );

        if (! $rec) {
            return response()->json([
                'found' => false,
                'message' => 'Belum ditemukan jadwal aktif di Pembuat Jadwal Kurikulum untuk mapel dan rombel ini.',
            ]);
        }

        return response()->json([
            'found' => true,
            'data' => $rec,
        ]);
    }

    /**
     * Cetak Jadwal Pembelajaran Resmi (Per Kelas / Per Guru / Master Dinding Sekolah).
     */
    public function printSchedule(Request $request, CurriculumTimetable $timetable): View
    {
        $this->requireViewer();
        $user = Auth::user();
        $roleCapacity = $this->resolveRoleCapacity($user);
        $isScopedLearnerView = in_array($roleCapacity, ['student', 'parent'], true);

        if ($isScopedLearnerView) {
            if (! $timetable->is_active) {
                abort(403, 'Jadwal KBM yang belum dipublikasikan tidak dapat dicetak.');
            }
            $scoped = $user ? $this->resolveScopedStudentContext($user, $roleCapacity) : ['class_ids' => []];
            $scopedClassIds = $scoped['class_ids'];
            if (empty($scopedClassIds)) {
                abort(403, 'Kelas siswa belum terdaftar untuk mencetak Jadwal KBM.');
            }
            if ($request->filled('class_id') && ! in_array((int) $request->query('class_id'), $scopedClassIds, true)) {
                abort(403, 'Anda hanya diizinkan mencetak Jadwal KBM untuk kelas Anda sendiri.');
            }
            if (in_array((string) $request->query('mode', 'class'), ['teacher', 'master'], true)) {
                abort(403, 'Mode cetak ini hanya tersedia untuk GTK dan Tim Kurikulum.');
            }

            $mode = 'class';
            $targetClassId = $request->filled('class_id') ? (int) $request->query('class_id') : $scopedClassIds[0];
            $selectedClass = SchoolClass::find($targetClassId);
            $classes = $selectedClass ? collect([$selectedClass]) : collect();
            $teachers = collect();
            $selectedTeacher = null;
            $periods = $timetable->periods()->orderBy('sort_order')->get();
            $entries = $timetable->entries()
                ->where('school_class_id', $targetClassId)
                ->with(['schoolClass', 'subject', 'teacher', 'room'])
                ->get();
        } else {
            $mode = (string) $request->query('mode', 'class'); // class | teacher | master
            $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();
            $teachers = Teacher::where('is_active', true)->orderBy('name')->get();
            $periods = $timetable->periods()->orderBy('sort_order')->get();
            $entries = $timetable->entries()->with(['schoolClass', 'subject', 'teacher', 'room'])->get();

            $selectedClass = SchoolClass::find($request->query('class_id', $classes->first()?->id));
            $selectedTeacher = Teacher::find($request->query('teacher_id', $user?->teacher?->id ?? $teachers->first()?->id));
        }

        $identity = SchoolIdentity::current();
        $school = SchoolSetting::pluck('value', 'key');
        $periodsByDay = $periods->groupBy('day');

        return view('curriculum_schedules.print', compact(
            'timetable',
            'mode',
            'classes',
            'teachers',
            'selectedClass',
            'selectedTeacher',
            'periods',
            'periodsByDay',
            'entries',
            'identity',
            'school'
        ));
    }

    /**
     * Ekspor Seluruh Jadwal Pembelajaran ke CSV (kompatibel Microsoft Excel).
     */
    public function exportCsv(CurriculumTimetable $timetable): StreamedResponse
    {
        $this->requireViewer();
        if (in_array($this->resolveRoleCapacity(Auth::user()), ['student', 'parent'], true)) {
            abort(403, 'Ekspor master jadwal CSV hanya diperuntukkan bagi GTK dan Tim Kurikulum.');
        }

        $entries = $timetable->entries()
            ->with(['schoolClass', 'subject', 'teacher', 'room'])
            ->orderBy('day')
            ->orderBy('period_number')
            ->orderBy('school_class_id')
            ->get();

        $filename = 'jadwal_pembelajaran_'.Str::slug($timetable->name).'_'.date('Ymd').'.csv';

        return response()->stream(function () use ($entries): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, ['HARI', 'JAM KE', 'MULAI', 'SELESAI', 'KELAS / ROMBEL', 'MATA PELAJARAN', 'GURU PENGAMPU', 'RUANGAN', 'STATUS']);

            foreach ($entries as $e) {
                fputcsv($handle, [
                    $e->day,
                    $e->period_number,
                    $e->start_time,
                    $e->end_time,
                    $e->schoolClass?->name ?? '-',
                    $e->subject?->name ?? '-',
                    $e->teacher?->name ?? '-',
                    $e->room?->name ?? 'Ruang Kelas Reguler',
                    $e->is_locked ? 'Terkunci' : 'Terjadwal',
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Urutkan ulang nomor Jam Ke-1..N dan sort_order per hari berdasarkan start_time.
     */
    protected function renumberDayPeriods(CurriculumTimetable $timetable, string $day): void
    {
        $dayPeriods = $timetable->periods()
            ->where('day', $day)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $jpNum = 0;
        foreach ($dayPeriods as $idx => $p) {
            $newPeriodNum = null;
            if ($p->is_kbm_slot) {
                $jpNum++;
                $newPeriodNum = $jpNum;
            }

            $p->update([
                'sort_order' => $idx + 1,
                'period_number' => $newPeriodNum,
            ]);

            if ($newPeriodNum !== null) {
                CurriculumTimetableEntry::where('period_id', $p->id)
                    ->update(['period_number' => $newPeriodNum]);
            }
        }
    }

    /**
     * @return array<int, int>|null
     */
    protected function parsePattern(?string $raw): ?array
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }

        $parts = preg_split('/[^0-9]+/', $clean) ?: [];
        $ints = array_values(array_filter(array_map('intval', $parts), fn (int $n): bool => $n > 0));

        return ! empty($ints) ? $ints : null;
    }

    /**
     * Ekstrak daftar aturan hari penuh ("Hari:*"), jam ke ("Hari:JP"), dan rentang jam ("Hari@HH:MM-HH:MM").
     *
     * @return array<int, string>
     */
    protected function extractBlockedSlots(Request $request): array
    {
        $slots = [];
        $fullDays = [];

        foreach ($request->input('blocked_days', []) as $day) {
            $d = trim((string) $day);
            if ($d !== '') {
                $fullDays[$d] = true;
                $slots[] = "{$d}:*";
            }
        }

        foreach ($request->input('blocked_slots', []) as $slot) {
            $clean = trim((string) $slot);
            if ($clean === '' || ! str_contains($clean, ':')) {
                continue;
            }
            [$dayPart, $jpPart] = array_pad(explode(':', $clean, 2), 2, '');
            $dayPart = trim($dayPart);
            $jpPart = trim($jpPart);
            if ($dayPart === '' || isset($fullDays[$dayPart])) {
                continue;
            }
            if ($jpPart === '*' || ctype_digit($jpPart)) {
                $slots[] = "{$dayPart}:{$jpPart}";
            }
        }

        $timeDays = $request->input('blocked_time_days', []);
        $timeStarts = $request->input('blocked_time_starts', []);
        $timeEnds = $request->input('blocked_time_ends', []);

        if (is_array($timeDays)) {
            foreach ($timeDays as $idx => $dayRaw) {
                $day = trim((string) $dayRaw);
                $start = trim((string) ($timeStarts[$idx] ?? ''));
                $end = trim((string) ($timeEnds[$idx] ?? ''));
                if ($day === '' || isset($fullDays[$day])) {
                    continue;
                }
                if (preg_match('/^\d{2}:\d{2}$/', $start) && preg_match('/^\d{2}:\d{2}$/', $end) && $end > $start) {
                    $slots[] = "{$day}@{$start}-{$end}";
                }
            }
        }

        return array_values(array_unique($slots));
    }
}
