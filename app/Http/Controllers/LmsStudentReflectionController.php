<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CourseClass;
use App\Models\LmsCourseTeacherReflection;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LmsStudentReflectionController extends Controller
{
    /**
     * Simpan refleksi & penilaian siswa terhadap guru pada kelas pembelajaran LMS.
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

        $reflection = LmsCourseTeacherReflection::create([
            'course_class_id' => $courseClass->id,
            'student_id' => $student->id,
            'teacher_id' => $courseClass->teacher_id,
            'reflection_date' => Carbon::now('Asia/Jakarta')->toDateString(),
            'topic_or_meeting' => $validated['topic_or_meeting'] ?: 'Pembelajaran Umum',
            'clarity_rating' => (int) $validated['clarity_rating'],
            'interaction_rating' => (int) $validated['interaction_rating'],
            'mastery_rating' => (int) $validated['mastery_rating'],
            'feedback_rating' => (int) $validated['feedback_rating'],
            'understanding_level' => $validated['understanding_level'],
            'reflection_text' => trim($validated['reflection_text']),
            'constructive_suggestion' => isset($validated['constructive_suggestion']) ? trim((string) $validated['constructive_suggestion']) : null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);

        AuditLog::log('LMS_STUDENT_TEACHER_REFLECTION_CREATED', 'LmsCourseTeacherReflection', $reflection->id, null, [
            'course_class_id' => $courseClass->id,
            'avg_rating' => $reflection->averageRating(),
            'understanding_level' => $reflection->understanding_level,
            'is_anonymous' => $reflection->is_anonymous,
        ]);

        return redirect()
            ->route('lms.course', ['courseClass' => $courseClass->id, 'tab' => 'refleksi_guru'])
            ->with('success', 'Terima kasih! Refleksi dan penilaian Anda terhadap pembelajaran guru telah tersimpan.');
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
