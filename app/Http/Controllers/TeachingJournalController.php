<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClassLearningAgenda;
use App\Models\CourseClass;
use App\Models\LmsSubjectAttendance;
use App\Models\SchoolSetting;
use App\Models\TeachingJournal;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TeachingJournalController extends Controller
{
    public function __construct(protected AttendanceService $attendanceService) {}

    /**
     * Halaman Utama Rekap Jurnal Mengajar Harian Guru SMAN 1 Lengkong
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isTeacher = $user->isTeacher();
        $isKurikulum = $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kepala_sekolah']);
        $teacher = $user->teacher;

        $classFilter = $request->query('course_class_id');
        $statusFilter = $request->query('status');

        $classesQuery = CourseClass::with(['subject', 'schoolClass', 'teacher'])->where('is_active', true);
        if ($isTeacher && ! $isKurikulum && $teacher) {
            $classesQuery->where('teacher_id', $teacher->id);
        }
        $myClasses = $classesQuery->get();

        $journalsQuery = TeachingJournal::with(['courseClass.subject', 'courseClass.schoolClass', 'teacher.user', 'learningObjective', 'lessonPlan', 'verifier']);

        if ($isTeacher && ! $isKurikulum && $teacher) {
            $journalsQuery->where('teacher_id', $teacher->id);
        }

        if ($classFilter) {
            $journalsQuery->where('course_class_id', $classFilter);
        }

        if ($statusFilter) {
            $journalsQuery->where('learning_achievement_status', $statusFilter);
        }

        $journals = $journalsQuery->orderByDesc('date')->orderByDesc('meeting_number')->paginate(20);

        // Rekap statistik jurnal
        $statsQuery = TeachingJournal::query();
        if ($isTeacher && ! $isKurikulum && $teacher) {
            $statsQuery->where('teacher_id', $teacher->id);
        }
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'tercapai' => (clone $statsQuery)->where('learning_achievement_status', 'TERCAPAI')->count(),
            'sebagian' => (clone $statsQuery)->where('learning_achievement_status', 'SEBAGIAN_TERCAPAI')->count(),
            'belum' => (clone $statsQuery)->where('learning_achievement_status', 'BELUM_TERCAPAI')->count(),
            'verified' => (clone $statsQuery)->where('is_verified_by_kurikulum', true)->count(),
        ];

        $nowWib = Carbon::now('Asia/Jakarta');
        $geofenceConfig = $this->attendanceService->getSchoolGeofenceConfig();

        $classScheduleMeta = [];
        foreach ($myClasses as $cls) {
            $hasExplicitSchedule = $cls->hasExplicitSchedule();
            $activeSlot = $cls->getActiveScheduleSlot($nowWib, true);

            $classScheduleMeta[$cls->id] = [
                'id' => $cls->id,
                'subject_id' => $cls->subject_id,
                'subject_name' => $cls->subject->name ?? '-',
                'class_name' => $cls->schoolClass->name ?? '-',
                'has_explicit_schedule' => $hasExplicitSchedule,
                'schedule_text' => $hasExplicitSchedule
                    ? $cls->schedule_text
                    : 'Jadwal hari & jam mengajar belum diatur di LMS',
                'slots' => $cls->getNormalizedSchedulesList(true),
                'is_active_now' => $activeSlot !== null,
                'active_slot' => $activeSlot,
                'course_url' => route('lms.course', $cls->id),
            ];
        }

        // Daftar jurnal dari kelas lain yang dapat diimpor materinya oleh guru
        $importableQuery = TeachingJournal::with(['courseClass.subject', 'courseClass.schoolClass', 'teacher'])
            ->whereHas('courseClass');

        if ($isTeacher && ! $isKurikulum && $teacher) {
            $mySubjectIds = $myClasses->pluck('subject_id')->filter()->unique()->values()->all();
            $importableQuery->where(function ($q) use ($teacher, $mySubjectIds) {
                $q->where('teacher_id', $teacher->id);
                if (! empty($mySubjectIds)) {
                    $q->orWhereHas('courseClass', fn ($cq) => $cq->whereIn('subject_id', $mySubjectIds));
                }
            });
        }

        $importableJournalsPayload = $importableQuery
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (TeachingJournal $item): array {
                return [
                    'id' => $item->id,
                    'course_class_id' => $item->course_class_id,
                    'subject_id' => $item->courseClass?->subject_id,
                    'subject_name' => $item->courseClass?->subject?->name ?? 'Mapel',
                    'class_name' => $item->courseClass?->schoolClass?->name ?? 'Kelas',
                    'teacher_name' => $item->teacher?->name ?? '-',
                    'date_label' => $item->date?->translatedFormat('d M Y') ?? '-',
                    'meeting_number' => $item->meeting_number,
                    'topic' => $item->topic,
                    'teaching_activities' => $item->teaching_activities,
                    'learning_objective_id' => $item->learning_objective_id,
                    'lesson_plan_id' => $item->lesson_plan_id,
                    'learning_achievement_status' => $item->learning_achievement_status,
                    'classroom_dynamics_notes' => $item->classroom_dynamics_notes ?? '',
                    'follow_up_action' => $item->follow_up_action ?? '',
                ];
            })
            ->values()
            ->all();

        $journalEditPayload = $journals->getCollection()
            ->mapWithKeys(function (TeachingJournal $item): array {
                $summary = is_array($item->student_attendance_summary) ? $item->student_attendance_summary : [];

                return [
                    $item->id => [
                        'id' => $item->id,
                        'update_url' => route('lms.journals.update', $item),
                        'course_class_id' => $item->course_class_id,
                        'subject_name' => $item->courseClass?->subject?->name ?? 'Mapel',
                        'class_name' => $item->courseClass?->schoolClass?->name ?? 'Kelas',
                        'date_label' => $item->date?->translatedFormat('l, d F Y') ?? '-',
                        'time_slot' => $item->time_slot ?: '-',
                        'meeting_number' => $item->meeting_number,
                        'topic' => $item->topic,
                        'teaching_activities' => $item->teaching_activities,
                        'learning_objective_id' => $item->learning_objective_id,
                        'lesson_plan_id' => $item->lesson_plan_id,
                        'learning_achievement_status' => $item->learning_achievement_status,
                        'classroom_dynamics_notes' => $item->classroom_dynamics_notes ?? '',
                        'follow_up_action' => $item->follow_up_action ?? '',
                        'hadir_count' => (int) ($summary['hadir'] ?? 0),
                        'sakit_count' => (int) ($summary['sakit'] ?? 0),
                        'izin_count' => (int) ($summary['izin'] ?? 0),
                        'alfa_count' => (int) ($summary['alfa'] ?? 0),
                    ],
                ];
            })
            ->all();

        return view('lms.journals.index', compact(
            'journals',
            'myClasses',
            'stats',
            'isKurikulum',
            'isTeacher',
            'classFilter',
            'statusFilter',
            'geofenceConfig',
            'classScheduleMeta',
            'importableJournalsPayload',
            'journalEditPayload',
            'nowWib'
        ));
    }

    /**
     * Simpan Jurnal Mengajar Baru Per Pertemuan KBM
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_class_id' => 'required|exists:course_classes,id',
            'imported_from_journal_id' => 'nullable|exists:teaching_journals,id',
            'date' => 'nullable|date',
            'meeting_number' => 'required|integer|min:1',
            'time_slot' => 'nullable|string|max:100',
            'topic' => 'required_without:imported_from_journal_id|nullable|string|max:255',
            'learning_objective_id' => 'nullable|exists:learning_objectives,id',
            'lesson_plan_id' => 'nullable|exists:lesson_plans,id',
            'subject_attendance_id' => 'nullable|exists:lms_subject_attendances,id',
            'teaching_activities' => 'required_without:imported_from_journal_id|nullable|string',
            'hadir_count' => 'nullable|integer|min:0',
            'sakit_count' => 'nullable|integer|min:0',
            'izin_count' => 'nullable|integer|min:0',
            'alfa_count' => 'nullable|integer|min:0',
            'learning_achievement_status' => 'required_without:imported_from_journal_id|nullable|in:TERCAPAI,SEBAGIAN_TERCAPAI,BELUM_TERCAPAI',
            'classroom_dynamics_notes' => 'nullable|string',
            'follow_up_action' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $user = Auth::user();
        $courseClass = CourseClass::with(['subject', 'schoolClass'])->findOrFail($validated['course_class_id']);

        if (! $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum'])) {
            if (! $user->teacher || $courseClass->teacher_id !== $user->teacher->id) {
                abort(403, 'Anda tidak memiliki hak akses mengajar pada kelas ini.');
            }
        }

        $importedFromJournal = null;
        if (! empty($validated['imported_from_journal_id'])) {
            $importedFromJournal = TeachingJournal::with('courseClass')->findOrFail($validated['imported_from_journal_id']);
            $canImportSource = $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kepala_sekolah'])
                || ($user->teacher && (
                    $importedFromJournal->teacher_id === $user->teacher->id
                    || $importedFromJournal->courseClass?->subject_id === $courseClass->subject_id
                ));
            if (! $canImportSource) {
                abort(403, 'Anda tidak berhak mengimpor jurnal dari kelas tersebut.');
            }

            $validated['topic'] = filled($validated['topic'] ?? null) ? $validated['topic'] : $importedFromJournal->topic;
            $validated['teaching_activities'] = filled($validated['teaching_activities'] ?? null)
                ? $validated['teaching_activities']
                : $importedFromJournal->teaching_activities;
            $validated['learning_achievement_status'] = $validated['learning_achievement_status']
                ?? $importedFromJournal->learning_achievement_status
                ?? 'TERCAPAI';
            $validated['learning_objective_id'] = $validated['learning_objective_id'] ?? $importedFromJournal->learning_objective_id;
            $validated['lesson_plan_id'] = $validated['lesson_plan_id'] ?? $importedFromJournal->lesson_plan_id;
            $validated['classroom_dynamics_notes'] = $request->exists('classroom_dynamics_notes')
                ? ($validated['classroom_dynamics_notes'] ?? null)
                : $importedFromJournal->classroom_dynamics_notes;
            $validated['follow_up_action'] = $request->exists('follow_up_action')
                ? ($validated['follow_up_action'] ?? null)
                : $importedFromJournal->follow_up_action;
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $todayDate = $nowWib->toDateString();

        if (! empty($validated['date']) && Carbon::parse($validated['date'], 'Asia/Jakarta')->toDateString() !== $todayDate) {
            return redirect()->back()->withInput()->with(
                'error',
                "Pengisian jurnal mengajar hanya dapat dilakukan pada tanggal hari ini ({$nowWib->locale('id')->translatedFormat('d F Y')}) sesuai jam mengajar aktif."
            );
        }

        if (! $courseClass->hasExplicitSchedule()) {
            return redirect()->back()->withInput()->with(
                'error',
                "Kelas {$courseClass->subject?->name} ({$courseClass->schoolClass?->name}) belum memiliki jadwal hari & jam mengajar di LMS. Silakan atur jadwal kelas terlebih dahulu di LMS."
            );
        }

        $activeSlot = $courseClass->getActiveScheduleSlot($nowWib, true);
        if ($activeSlot === null) {
            AuditLog::log('TEACHING_JOURNAL_OUTSIDE_SCHEDULE', 'CourseClass', $courseClass->id, null, [
                'teacher_id' => $courseClass->teacher_id ?: ($user->teacher?->id),
                'attempted_at_wib' => $nowWib->format('Y-m-d H:i:s'),
                'configured_schedule' => $courseClass->schedule_text,
            ]);

            return redirect()->back()->withInput()->with(
                'error',
                "Di luar jam mengajar! Jurnal mengajar {$courseClass->subject?->name} ({$courseClass->schoolClass?->name}) hanya dapat diisi pada jadwal: {$courseClass->schedule_text}. Waktu saat ini: {$nowWib->locale('id')->translatedFormat('l, H:i')} WIB."
            );
        }

        $userLat = isset($validated['latitude']) && is_numeric($validated['latitude']) ? (float) $validated['latitude'] : null;
        $userLng = isset($validated['longitude']) && is_numeric($validated['longitude']) ? (float) $validated['longitude'] : null;

        $geofenceCheck = $this->attendanceService->validateSchoolGeofence($userLat, $userLng, 'pengisian jurnal mengajar sekolah');
        if (! $geofenceCheck['allowed']) {
            if ($geofenceCheck['error_code'] === 'OUT_OF_RADIUS') {
                AuditLog::log('TEACHING_JOURNAL_OUT_OF_GEOFENCE', 'CourseClass', $courseClass->id, null, [
                    'teacher_id' => $courseClass->teacher_id ?: ($user->teacher?->id),
                    'user_distance' => $geofenceCheck['distance'],
                    'allowed_radius' => $geofenceCheck['allowed_radius'],
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                ]);
            }

            return redirect()->back()->withInput()->with('error', $geofenceCheck['message']);
        }

        $teacherId = $courseClass->teacher_id ?: ($user->teacher?->id);

        $attendanceSummary = [
            'hadir' => $validated['hadir_count'] ?? 0,
            'sakit' => $validated['sakit_count'] ?? 0,
            'izin' => $validated['izin_count'] ?? 0,
            'alfa' => $validated['alfa_count'] ?? 0,
        ];

        // Jika ada relasi presensi kelas, kita bisa ambil rekap otomatisnya jika belum diisi manual
        if (! empty($validated['subject_attendance_id']) && empty($validated['hadir_count'])) {
            $attendance = LmsSubjectAttendance::with('logs')->find($validated['subject_attendance_id']);
            if ($attendance) {
                $logs = $attendance->logs;
                $attendanceSummary = [
                    'hadir' => $logs->where('status', 'HADIR')->count(),
                    'sakit' => $logs->where('status', 'SAKIT')->count(),
                    'izin' => $logs->where('status', 'IZIN')->count(),
                    'alfa' => $logs->where('status', 'ALFA')->count(),
                ];
            }
        }

        $journal = TeachingJournal::create([
            'course_class_id' => $courseClass->id,
            'teacher_id' => $teacherId,
            'lesson_plan_id' => $validated['lesson_plan_id'] ?? null,
            'learning_objective_id' => $validated['learning_objective_id'] ?? null,
            'subject_attendance_id' => $validated['subject_attendance_id'] ?? null,
            'date' => $todayDate,
            'meeting_number' => $validated['meeting_number'],
            'time_slot' => $activeSlot['label'],
            'topic' => $validated['topic'],
            'teaching_activities' => $validated['teaching_activities'],
            'student_attendance_summary' => $attendanceSummary,
            'learning_achievement_status' => $validated['learning_achievement_status'],
            'classroom_dynamics_notes' => $validated['classroom_dynamics_notes'] ?? null,
            'follow_up_action' => $validated['follow_up_action'] ?? null,
            'is_verified_by_kurikulum' => false,
            'latitude' => $userLat,
            'longitude' => $userLng,
            'distance_meters' => $userLat !== null && $userLng !== null ? $geofenceCheck['distance'] : null,
        ]);

        if (class_exists(ClassLearningAgenda::class)) {
            ClassLearningAgenda::syncFromTeachingJournal($journal);
        }

        AuditLog::log('TEACHING_JOURNAL_CREATED', 'TeachingJournal', $journal->id, null, [
            'topic' => $journal->topic,
            'meeting' => $journal->meeting_number,
            'time_slot' => $journal->time_slot,
            'distance_meters' => $journal->distance_meters,
            'geofence_enabled' => $geofenceCheck['geofence_enabled'],
            'imported_from_journal_id' => $importedFromJournal?->id,
        ]);

        $redirectRoute = $request->input('redirect_to_course')
            ? route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'jurnal'])
            : route('lms.journals.index');

        return redirect($redirectRoute)->with('success', "Jurnal mengajar pertemuan ke-{$journal->meeting_number} berhasil dicatat.");
    }

    /**
     * Perbarui / Edit Jurnal Mengajar yang Telah Dibuat
     */
    public function update(Request $request, TeachingJournal $journal): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kepala_sekolah'])) {
            if (! $user->teacher || $journal->teacher_id !== $user->teacher->id) {
                abort(403, 'Anda tidak berhak mengubah jurnal ini.');
            }
        }

        $validated = $request->validate([
            'meeting_number' => 'required|integer|min:1',
            'topic' => 'required|string|max:255',
            'learning_objective_id' => 'nullable|exists:learning_objectives,id',
            'lesson_plan_id' => 'nullable|exists:lesson_plans,id',
            'teaching_activities' => 'required|string',
            'hadir_count' => 'nullable|integer|min:0',
            'sakit_count' => 'nullable|integer|min:0',
            'izin_count' => 'nullable|integer|min:0',
            'alfa_count' => 'nullable|integer|min:0',
            'learning_achievement_status' => 'required|in:TERCAPAI,SEBAGIAN_TERCAPAI,BELUM_TERCAPAI',
            'classroom_dynamics_notes' => 'nullable|string',
            'follow_up_action' => 'nullable|string',
        ]);

        $existingSummary = is_array($journal->student_attendance_summary) ? $journal->student_attendance_summary : [];
        $attendanceSummary = [
            'hadir' => (int) ($validated['hadir_count'] ?? ($existingSummary['hadir'] ?? 0)),
            'sakit' => (int) ($validated['sakit_count'] ?? ($existingSummary['sakit'] ?? 0)),
            'izin' => (int) ($validated['izin_count'] ?? ($existingSummary['izin'] ?? 0)),
            'alfa' => (int) ($validated['alfa_count'] ?? ($existingSummary['alfa'] ?? 0)),
        ];

        $oldValues = [
            'topic' => $journal->topic,
            'meeting_number' => $journal->meeting_number,
            'learning_achievement_status' => $journal->learning_achievement_status,
        ];

        $journal->update([
            'meeting_number' => $validated['meeting_number'],
            'learning_objective_id' => $validated['learning_objective_id'] ?? $journal->learning_objective_id,
            'lesson_plan_id' => $validated['lesson_plan_id'] ?? $journal->lesson_plan_id,
            'topic' => $validated['topic'],
            'teaching_activities' => $validated['teaching_activities'],
            'student_attendance_summary' => $attendanceSummary,
            'learning_achievement_status' => $validated['learning_achievement_status'],
            'classroom_dynamics_notes' => $validated['classroom_dynamics_notes'] ?? null,
            'follow_up_action' => $validated['follow_up_action'] ?? null,
        ]);

        if (class_exists(ClassLearningAgenda::class)) {
            ClassLearningAgenda::syncFromTeachingJournal($journal);
        }

        AuditLog::log('TEACHING_JOURNAL_UPDATED', 'TeachingJournal', $journal->id, $oldValues, [
            'topic' => $journal->topic,
            'meeting' => $journal->meeting_number,
            'learning_achievement_status' => $journal->learning_achievement_status,
        ]);

        return back()->with('success', "Jurnal mengajar pertemuan ke-{$journal->meeting_number} berhasil diperbarui.");
    }

    /**
     * Hapus Catatan Jurnal Mengajar
     */
    public function destroy(TeachingJournal $journal): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum'])) {
            if (! $user->teacher || $journal->teacher_id !== $user->teacher->id) {
                abort(403, 'Anda tidak berhak menghapus jurnal ini.');
            }
        }

        $journal->delete();

        return back()->with('success', 'Jurnal mengajar berhasil dihapus.');
    }

    /**
     * Supervisi & Verifikasi Jurnal Mengajar oleh Kurikulum / Pimpinan
     */
    public function verify(Request $request, TeachingJournal $journal): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kepala_sekolah'])) {
            abort(403, 'Hanya tim supervisi kurikulum dan pimpinan yang dapat memverifikasi jurnal.');
        }

        $validated = $request->validate([
            'verification_notes' => 'nullable|string',
        ]);

        $journal->update([
            'is_verified_by_kurikulum' => true,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'verification_notes' => $validated['verification_notes'] ?: 'Jurnal KBM terverifikasi dan memenuhi standar pelaksanaan.',
        ]);

        AuditLog::log('TEACHING_JOURNAL_VERIFIED', 'TeachingJournal', $journal->id, null, [
            'verifier' => $user->name,
        ]);

        return back()->with('success', "Jurnal KBM pertemuan ke-{$journal->meeting_number} berhasil diverifikasi.");
    }

    /**
     * Cetak Resmi Agenda & Jurnal Mengajar Guru SMAN 1 Lengkong
     */
    public function print(Request $request): View
    {
        $user = Auth::user();
        $isTeacher = $user->isTeacher();
        $isKurikulum = $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum', 'kepala_sekolah']);
        $teacher = $user->teacher;

        $classId = $request->query('course_class_id');
        $targetClass = null;

        $journalsQuery = TeachingJournal::with(['courseClass.subject', 'courseClass.schoolClass', 'teacher.user', 'learningObjective', 'lessonPlan', 'verifier']);

        if ($classId) {
            $targetClass = CourseClass::with(['subject', 'schoolClass', 'teacher.user'])->findOrFail($classId);
            if ($isTeacher && ! $isKurikulum && $teacher && $targetClass->teacher_id !== $teacher->id) {
                abort(403, 'Anda tidak memiliki hak akses mencetak jurnal kelas ini.');
            }
            $journalsQuery->where('course_class_id', $classId);
        } elseif ($isTeacher && ! $isKurikulum && $teacher) {
            $journalsQuery->where('teacher_id', $teacher->id);
        }

        $journals = $journalsQuery->orderBy('date')->orderBy('meeting_number')->get();

        $settings = SchoolSetting::whereIn('key', [
            'school_name',
            'school_kop',
            'school_address',
            'school_principal',
            'principal_nip',
            'wakasek_kurikulum_name',
            'wakasek_kurikulum_nip',
        ])->pluck('value', 'key');

        return view('lms.journals.print', compact('journals', 'targetClass', 'settings', 'teacher'));
    }
}
