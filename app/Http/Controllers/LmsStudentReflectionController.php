<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\LmsCourseTeacherReflection;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class LmsStudentReflectionController extends Controller
{
    /**
     * Simpan refleksi & penilaian siswa terhadap guru pada kelas pembelajaran LMS.
     * Aktif setiap kali jadwal pelajaran kelas sedang berlangsung (WIB) dan tercatat per tanggal + sesi jadwal.
     */
    public function store(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        if (! $user->isStudent() || ! $student) {
            abort(403, 'Fitur ini khusus bagi peserta didik untuk memberikan refleksi pembelajaran terhadap guru.');
        }

        if ((int) $student->class_id !== (int) $courseClass->class_id) {
            abort(403, 'Anda tidak terdaftar sebagai peserta didik pada kelas pembelajaran ini.');
        }

        $validated = $request->validate([
            'reflection_date' => 'nullable|date',
            'schedule_slot' => 'nullable|string|max:60',
            'topic_or_meeting' => 'nullable|string|max:255',
            'clarity_rating' => 'required|integer|min:1|max:5',
            'interaction_rating' => 'required|integer|min:1|max:5',
            'mastery_rating' => 'required|integer|min:1|max:5',
            'feedback_rating' => 'required|integer|min:1|max:5',
            'understanding_level' => 'required|in:SANGAT_PAHAM,PAHAM,CUKUP_PAHAM,PERLU_PENDALAMAN',
            'reflection_text' => 'required|string|min:10|max:3000',
            'constructive_suggestion' => 'nullable|string|max:1500',
            'is_anonymous' => 'nullable|boolean',
        ]);

        $nowWib = Carbon::now('Asia/Jakarta');
        $todayDate = $nowWib->toDateString();
        $todayLabel = $nowWib->copy()->locale('id')->translatedFormat('l, d F Y');

        if (! empty($validated['reflection_date']) && Carbon::parse($validated['reflection_date'], 'Asia/Jakarta')->toDateString() !== $todayDate) {
            return redirect()
                ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
                ->withInput()
                ->with('error', "Pengisian refleksi guru hanya dapat dilakukan pada tanggal jadwal pelajaran hari ini ({$todayLabel}).");
        }

        if (! $courseClass->hasExplicitSchedule()) {
            return redirect()
                ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
                ->withInput()
                ->with('error', "Kelas {$courseClass->subject?->name} ({$courseClass->schoolClass?->name}) belum memiliki jadwal hari & jam pelajaran di LMS. Refleksi aktif otomatis setelah jadwal pelajaran ditetapkan.");
        }

        $activeSlot = $courseClass->getActiveScheduleSlot($nowWib, true);
        if ($activeSlot === null) {
            AuditLog::log('LMS_STUDENT_REFLECTION_OUTSIDE_SCHEDULE', 'CourseClass', $courseClass->id, null, [
                'student_id' => $student->id,
                'attempted_at_wib' => $nowWib->format('Y-m-d H:i:s'),
                'configured_schedule' => $courseClass->schedule_text,
            ]);

            return redirect()
                ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
                ->withInput()
                ->with('error', "Di luar jadwal pelajaran kelas! Refleksi & penilaian guru untuk {$courseClass->subject?->name} hanya aktif setiap ada jadwal pelajaran di kelas ({$courseClass->schedule_text}). Waktu saat ini: {$todayLabel} • {$nowWib->format('H:i')} WIB.");
        }

        $hasScheduleColumns = Schema::hasColumn('lms_course_teacher_reflections', 'schedule_slot');
        $alreadySubmittedForSlot = LmsCourseTeacherReflection::where('course_class_id', $courseClass->id)
            ->where('student_id', $student->id)
            ->whereDate('reflection_date', $todayDate)
            ->when($hasScheduleColumns, fn ($q) => $q->where('schedule_slot', $activeSlot['label']))
            ->exists();

        if ($alreadySubmittedForSlot) {
            return redirect()
                ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
                ->with('error', "Anda sudah mengisi refleksi & penilaian guru untuk jadwal hari ini ({$todayLabel} • {$activeSlot['label']}). Fitur akan aktif kembali pada jadwal pelajaran berikutnya.");
        }

        $payload = [
            'course_class_id' => $courseClass->id,
            'student_id' => $student->id,
            'teacher_id' => $courseClass->teacher_id,
            'reflection_date' => $todayDate,
            'topic_or_meeting' => $validated['topic_or_meeting'] ?: 'Pembelajaran Umum',
            'clarity_rating' => (int) $validated['clarity_rating'],
            'interaction_rating' => (int) $validated['interaction_rating'],
            'mastery_rating' => (int) $validated['mastery_rating'],
            'feedback_rating' => (int) $validated['feedback_rating'],
            'understanding_level' => $validated['understanding_level'],
            'reflection_text' => trim($validated['reflection_text']),
            'constructive_suggestion' => isset($validated['constructive_suggestion']) ? trim((string) $validated['constructive_suggestion']) : null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ];

        if ($hasScheduleColumns) {
            $payload['schedule_day'] = $activeSlot['day'];
            $payload['schedule_slot'] = $activeSlot['label'];
        }

        $reflection = LmsCourseTeacherReflection::create($payload);

        AuditLog::log('LMS_STUDENT_TEACHER_REFLECTION_CREATED', 'LmsCourseTeacherReflection', $reflection->id, null, [
            'course_class_id' => $courseClass->id,
            'reflection_date' => $todayDate,
            'schedule_day' => $activeSlot['day'],
            'schedule_slot' => $activeSlot['label'],
            'avg_rating' => $reflection->averageRating(),
            'understanding_level' => $reflection->understanding_level,
            'is_anonymous' => $reflection->is_anonymous,
        ]);

        return redirect()
            ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
            ->with('success', "Terima kasih! Refleksi & penilaian guru untuk jadwal {$todayLabel} ({$activeSlot['label']}) berhasil tersimpan.");
    }

    /**
     * Tanggapan / umpan balik guru atau kurikulum atas refleksi siswa.
     */
    public function respond(Request $request, CourseClass $courseClass, LmsCourseTeacherReflection $reflection): RedirectResponse
    {
        if ((int) $reflection->course_class_id !== (int) $courseClass->id) {
            abort(404);
        }

        $user = Auth::user();
        $canRespond = $user->isAdmin()
            || $user->isWakasekKurikulum()
            || $user->isSuperAdmin()
            || $user->isKepalaSekolah()
            || ($user->teacher && (int) $user->teacher->id === (int) $courseClass->teacher_id);

        if (! $canRespond) {
            abort(403, 'Anda tidak berhak menanggapi refleksi pada kelas pembelajaran ini.');
        }

        $validated = $request->validate([
            'teacher_response' => 'required|string|min:3|max:2000',
        ]);

        $reflection->update([
            'teacher_response' => trim($validated['teacher_response']),
            'responded_by' => $user->id,
            'responded_at' => now(),
        ]);

        return redirect()
            ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
            ->with('success', 'Tanggapan guru atas refleksi siswa berhasil disimpan.');
    }

    /**
     * Hapus refleksi oleh siswa pemilik atau pengelola kurikulum/admin.
     */
    public function destroy(CourseClass $courseClass, LmsCourseTeacherReflection $reflection): RedirectResponse
    {
        if ((int) $reflection->course_class_id !== (int) $courseClass->id) {
            abort(404);
        }

        $user = Auth::user();
        $isOwnerStudent = $user->student && (int) $user->student->id === (int) $reflection->student_id;
        $isPrivileged = $user->hasAnyRole(['super_admin', 'admin', 'wakasek_kurikulum']);

        if (! $isOwnerStudent && ! $isPrivileged) {
            abort(403, 'Anda tidak berhak menghapus catatan refleksi ini.');
        }

        $reflection->delete();

        return redirect()
            ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
            ->with('success', 'Catatan refleksi pembelajaran telah dihapus.');
    }
}
