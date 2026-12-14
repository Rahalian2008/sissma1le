<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CbtAnswer;
use App\Models\CbtExam;
use App\Models\CbtRoomStudent;
use App\Models\CbtSession;
use App\Models\CbtViolation;
use App\Models\Student;
use App\Services\CbtGeofenceService;
use App\Services\CbtGradingService;
use App\Services\CbtLiveVideoSignalingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CbtStudentController extends Controller
{
    /**
     * Portal Ujian Siswa (Daftar Ujian Tersedia & Riwayat).
     */
    public function index(): View
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            abort(403, 'Profil siswa tidak ditemukan untuk akun ini.');
        }

        $classId = $student->class_id;

        // Ambil ujian yang ditugaskan ke kelas siswa atau secara manual ke ruang ujian siswa
        $exams = CbtExam::with(['subject', 'teacher.user'])
            ->whereIn('status', ['published', 'ongoing'])
            ->where(function ($q) use ($classId, $student): void {
                $q->whereHas('classes', function ($sub) use ($classId): void {
                    $sub->where('school_classes.id', $classId);
                })->orWhereHas('sessions', function ($sub) use ($student): void {
                    $sub->where('student_id', $student->id);
                });
            })
            ->latest('start_time')
            ->get();

        // Ambil sesi ujian siswa yang sudah ada + ruang master siswa jika terdaftar
        $sessions = CbtSession::where('student_id', $student->id)
            ->whereIn('cbt_exam_id', $exams->pluck('id'))
            ->get()
            ->keyBy('cbt_exam_id');

        $masterRoomName = Schema::hasTable('cbt_room_students')
            ? CbtRoomStudent::with('room')->where('student_id', $student->id)->first()?->room?->name
            : null;

        return view('cbt.student.index', compact('student', 'exams', 'sessions', 'masterRoomName'));
    }

    /**
     * Mulai atau Lanjutkan Ujian (Validasi Token, Geofence & Inisialisasi Sesi).
     */
    public function start(Request $request, CbtExam $exam, CbtGeofenceService $geofence): RedirectResponse
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return back()->with('error', 'Data siswa tidak ditemukan.');
        }

        // 1. Validasi Akses Perorangan Siswa
        $existingSession = CbtSession::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existingSession && $existingSession->is_allowed === false) {
            return back()->with('error', '❌ Akses Ujian Dinonaktifkan: Akses ujian Anda saat ini sedang dinonaktifkan oleh Guru/Pengawas ruang. Silakan hubungi pengawas ruang untuk mengaktifkannya.');
        }

        // 2. Validasi Token Ujian jika ujian MEWAJIBKAN token (Bypass jika require_token = false)
        if ($exam->require_token && ! empty($exam->token)) {
            $inputToken = strtoupper(trim($request->input('token', '')));
            if ($inputToken !== strtoupper($exam->token)) {
                return back()->with('error', 'Token ujian yang Anda masukkan salah. Silakan tanyakan token kepada pengawas ujian.');
            }
        }

        // 3. Validasi Jadwal Ujian
        if ($exam->start_time && now()->lt($exam->start_time)) {
            return back()->with('error', "Ujian belum dimulai. Ujian dibuka pada: {$exam->start_time->translatedFormat('d F Y H:i')}.");
        }

        if ($exam->end_time && now()->gt($exam->end_time)) {
            return back()->with('error', 'Waktu ujian telah berakhir.');
        }

        // 3. Validasi Geofence (Penguncian Lokasi Sekolah)
        if ($exam->enable_geofence) {
            $lat = $request->filled('latitude') ? (float) $request->latitude : null;
            $lng = $request->filled('longitude') ? (float) $request->longitude : null;

            $geoResult = $geofence->verifyLocation($exam, $lat, $lng);
            if (! $geoResult['is_allowed']) {
                $dist = $geoResult['distance_meters'];
                $rad = $geoResult['allowed_radius'];

                return back()->with('error', "❌ Lokasi Tidak Valid: Anda terdeteksi berada di luar area sekolah ({$dist} meter dari pusat sekolah, batas maksimal {$rad} meter). Ujian ini mewajibkan Anda berada di lingkungan sekolah.");
            }
        }

        $rawSignature = trim((string) $request->input('attendance_signature', ''));
        $validSignatureData = null;
        if ($rawSignature !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,([A-Za-z0-9+\/=]+)$/i', $rawSignature)) {
            if (strlen($rawSignature) <= 260_000) {
                $validSignatureData = $rawSignature;
            }
        }

        if ($request->boolean('attendance_signature_required') && ($exam->enable_attendance_signature ?? true) && $validSignatureData === null) {
            return back()->with('error', 'Silakan bubuhkan tanda tangan digital Anda sebagai daftar hadir sebelum masuk ujian.');
        }

        $masterRoomName = Schema::hasTable('cbt_room_students')
            ? CbtRoomStudent::with('room')->where('student_id', $student->id)->first()?->room?->name
            : null;
        $fallbackRoomName = (is_array($exam->available_rooms) && ! empty($exam->available_rooms))
            ? trim((string) ($exam->available_rooms[0] ?? 'Ruang 01'))
            : 'Ruang 01';
        $resolvedRoomName = $masterRoomName ?: ($fallbackRoomName !== '' ? $fallbackRoomName : 'Ruang 01');

        // 4. Buat atau Lanjutkan Sesi Ujian
        $sessionAttributes = [
            'session_token' => Str::random(40),
            'status' => 'in_progress',
            'started_at' => now(),
            'remaining_seconds' => $exam->duration_minutes * 60,
            'student_latitude' => $request->latitude,
            'student_longitude' => $request->longitude,
            'student_distance_meters' => $geoResult['distance_meters'] ?? null,
            'student_ip' => $request->ip(),
            'student_user_agent' => $request->userAgent(),
        ];
        if ($validSignatureData !== null) {
            $sessionAttributes['attendance_signature_data'] = $validSignatureData;
            $sessionAttributes['attendance_signed_at'] = now();
            $sessionAttributes['attendance_validated'] = true;
        }
        if (Schema::hasColumn('cbt_sessions', 'room_name')) {
            $sessionAttributes['room_name'] = $resolvedRoomName;
        }

        $session = CbtSession::firstOrCreate(
            [
                'cbt_exam_id' => $exam->id,
                'student_id' => $student->id,
            ],
            $sessionAttributes
        );

        // Jika sudah selesai sebelumnya
        if ($session->status === 'submitted') {
            return redirect()->route('cbt.student.result', $exam->id)
                ->with('info', 'Anda telah menyelesaikan ujian ini.');
        }

        // Jika terblokir
        if ($session->is_blocked) {
            return redirect()->route('cbt.student.take', $exam->id);
        }

        // Jika baru dimulai
        if ($session->status === 'not_started') {
            $startUpdates = [
                'status' => 'in_progress',
                'started_at' => now(),
                'remaining_seconds' => $exam->duration_minutes * 60,
                'student_latitude' => $request->latitude,
                'student_longitude' => $request->longitude,
                'student_ip' => $request->ip(),
                'student_user_agent' => $request->userAgent(),
            ];
            if ($validSignatureData !== null) {
                $startUpdates['attendance_signature_data'] = $validSignatureData;
                $startUpdates['attendance_signed_at'] = now();
                $startUpdates['attendance_validated'] = true;
            }
            if (empty($session->room_name) && Schema::hasColumn('cbt_sessions', 'room_name')) {
                $startUpdates['room_name'] = $resolvedRoomName;
            }
            $session->update($startUpdates);

            AuditLog::log('CBT_EXAM_STARTED', 'CbtExam', $exam->id, null, [
                'title' => $exam->title,
                'room_name' => $startUpdates['room_name'] ?? $session->room_name,
                'student' => $student->name,
            ]);
        } else {
            $extraUpdates = [];
            if (empty($session->room_name) && Schema::hasColumn('cbt_sessions', 'room_name')) {
                $extraUpdates['room_name'] = $resolvedRoomName;
            }
            if ($validSignatureData !== null && empty($session->attendance_signature_data)) {
                $extraUpdates['attendance_signature_data'] = $validSignatureData;
                $extraUpdates['attendance_signed_at'] = now();
                $extraUpdates['attendance_validated'] = true;
            }
            if (! empty($extraUpdates)) {
                $session->update($extraUpdates);
            }
        }

        return redirect()->route('cbt.student.take', $exam->id);
    }

    /**
     * Lembar Mengerjakan Ujian CBT (Test Player Interaktif).
     */
    public function take(CbtExam $exam): View|RedirectResponse
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return redirect()->route('cbt.student.index');
        }

        $session = CbtSession::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $session) {
            return redirect()->route('cbt.student.index')
                ->with('error', 'Sesi ujian belum dimulai. Silakan klik Masuk Ujian untuk memulai.');
        }

        if ($session->is_allowed === false) {
            return redirect()->route('cbt.student.index')
                ->with('error', '❌ Akses Ujian Dinonaktifkan: Akses ujian Anda sedang dinonaktifkan oleh Guru/Pengawas.');
        }

        if ($session->status === 'submitted') {
            return redirect()->route('cbt.student.result', $exam->id);
        }

        // Ambil soal ujian (pastikan reorder agar randomisasi benar-benar bekerja dan deterministik per siswa)
        $questionsQuery = $exam->questions();
        if ($exam->randomize_questions) {
            $questions = $questionsQuery->reorder()->get()->shuffle($student->id)->values();
        } else {
            $questions = $questionsQuery->orderBy('question_number')->get();
        }

        if ($exam->randomize_options) {
            $questions->each(function ($q) use ($student): void {
                if (in_array($q->question_type, ['multiple_choice', 'complex_multiple_choice'], true)) {
                    $opts = $q->normalized_options;
                    if (count($opts) > 1) {
                        mt_srand($student->id * 1000 + $q->id);
                        shuffle($opts);
                        mt_srand();

                        $relabeled = [];
                        foreach (array_values($opts) as $idx => $opt) {
                            $opt['display_key'] = chr(65 + $idx);
                            $relabeled[] = $opt;
                        }

                        $q->setAttribute('randomized_options_override', $relabeled);
                    }
                } elseif ($q->question_type === 'matching') {
                    $pairs = $q->normalized_options;
                    if (count($pairs) > 1) {
                        mt_srand($student->id * 1000 + $q->id);
                        shuffle($pairs);
                        mt_srand();

                        $q->setAttribute('randomized_responses_override', array_values($pairs));
                    }
                }
            });
        }

        // Ambil jawaban yang sudah tersimpan
        $answers = $session->answers()->get()->keyBy('cbt_exam_question_id');

        return view('cbt.student.take', compact('exam', 'session', 'student', 'questions', 'answers'));
    }

    /**
     * Simpan Jawaban Siswa per Soal (Auto-Save Endpoint).
     */
    public function saveAnswer(Request $request, CbtExam $exam, CbtGradingService $grading): JsonResponse
    {
        $user = Auth::user();
        $studentId = Student::where('user_id', $user->id)->value('id');

        if (! $studentId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $session = CbtSession::select(['id', 'cbt_exam_id', 'student_id', 'status', 'is_blocked', 'remaining_seconds'])
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->first();

        if (! $session || $session->status === 'submitted') {
            return response()->json(['success' => false, 'message' => 'Sesi ujian telah berakhir'], 400);
        }

        if ($session->is_blocked) {
            return response()->json(['success' => false, 'message' => 'Ujian terblokir', 'is_blocked' => true], 403);
        }

        $questionId = (int) $request->input('question_id');
        $answerData = $request->input('answer');
        $isDoubtful = $request->boolean('is_doubtful');
        $remainingSeconds = $request->filled('remaining_seconds') ? (int) $request->remaining_seconds : null;

        // Update sisa waktu jika dikirimkan
        if ($remainingSeconds !== null && $remainingSeconds >= 0) {
            CbtSession::where('id', $session->id)->update(['remaining_seconds' => $remainingSeconds]);
        }

        if ($questionId <= 0 || $request->boolean('timer_only')) {
            return response()->json([
                'success' => true,
                'timer_synced' => true,
            ]);
        }

        // Simpan atau update jawaban
        $answer = CbtAnswer::updateOrCreate(
            [
                'cbt_session_id' => $session->id,
                'cbt_exam_question_id' => $questionId,
            ],
            [
                'answer' => $answerData,
                'is_doubtful' => $isDoubtful,
                'answered_at' => now(),
            ]
        );

        // Langsung lakukan penilaian objektif di background
        $grading->gradeAnswer($answer);

        $answeredCount = $session->answers()->whereNotNull('answer')->count();

        return response()->json([
            'success' => true,
            'answered_count' => $answeredCount,
            'is_doubtful' => $isDoubtful,
        ]);
    }

    /**
     * Terima Snapshot / Stream Frame Kamera Wajah Siswa & Status Monitor Secara Real-Time.
     */
    public function uploadCameraSnapshot(Request $request, CbtExam $exam, CbtLiveVideoSignalingService $signaling): JsonResponse
    {
        $user = Auth::user();
        $studentId = (int) Cache::remember("cbt:user_stu_id:{$user->id}", 300, fn () => Student::where('user_id', $user->id)->value('id') ?? 0);

        if ($studentId <= 0) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $session = CbtSession::select(['id', 'cbt_exam_id', 'student_id', 'status', 'camera_status', 'last_camera_snapshot_path', 'last_camera_at'])
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->first();

        if (! $session || $session->status === 'submitted') {
            return response()->json(['success' => false, 'message' => 'Sesi ujian telah berakhir'], 400);
        }

        $cameraStatus = in_array($request->input('camera_status'), ['active', 'off', 'denied', 'inactive'], true)
            ? (string) $request->input('camera_status')
            : 'active';

        $snapshotPath = $session->last_camera_snapshot_path;
        $binary = null;

        if ($request->hasFile('snapshot') && $request->file('snapshot')?->isValid()) {
            $uploaded = $request->file('snapshot');
            if ($uploaded->getSize() <= 700_000) {
                $binary = file_get_contents($uploaded->getRealPath());
            }
        } elseif ($request->filled('image_data')) {
            $rawData = (string) $request->input('image_data');
            if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $rawData, $matches)) {
                $decoded = base64_decode($matches[2], true);
                if ($decoded !== false && strlen($decoded) <= 700_000) {
                    $binary = $decoded;
                }
            }
        } elseif ($request->filled('snapshot_data_url')) {
            $rawData = (string) $request->input('snapshot_data_url');
            if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $rawData, $matches)) {
                $decoded = base64_decode($matches[2], true);
                if ($decoded !== false && strlen($decoded) <= 700_000) {
                    $binary = $decoded;
                }
            }
        }

        $frameTs = $signaling->getLiveFrameTimestamp($session->id);
        $storedNewBinary = false;

        if ($binary !== null && strlen($binary) > 100 && strlen($binary) <= 700_000) {
            $dirPath = "cbt_proctoring/{$exam->id}";
            Storage::disk('local')->makeDirectory($dirPath);
            $relativePath = "{$dirPath}/session_{$session->id}.jpg";
            if (Storage::disk('local')->put($relativePath, $binary)) {
                $snapshotPath = $relativePath;
                $cameraStatus = 'active';
                $frameTs = $signaling->touchLiveFrameTimestamp($session->id);
                $storedNewBinary = true;
            }
        }

        $capturedAt = now();
        $isLiveFrame = $request->boolean('is_live_frame');
        $dbTouchSeconds = (int) config('cbt.live_stream.db_touch_interval_seconds', 8);
        $shouldPersistDb = ! $isLiveFrame
            || ! $storedNewBinary
            || $session->camera_status !== $cameraStatus
            || $session->last_camera_snapshot_path !== $snapshotPath
            || $session->last_camera_at === null
            || $session->last_camera_at->diffInSeconds($capturedAt) >= $dbTouchSeconds;

        if ($shouldPersistDb) {
            CbtSession::where('id', $session->id)->update([
                'camera_status' => $cameraStatus,
                'last_camera_snapshot_path' => $snapshotPath,
                'last_camera_at' => $capturedAt,
            ]);
        }

        $watchersCount = $signaling->getWatchersCount($session->id);

        return response()->json([
            'success' => true,
            'camera_status' => $cameraStatus,
            'has_snapshot' => ! empty($snapshotPath),
            'snapshot_url' => $snapshotPath ? route('cbt.exams.camera_feed', [$exam->id, $session->id], false).'?v='.($frameTs > 0 ? $frameTs : $capturedAt->timestamp) : null,
            'frame_ts' => $frameTs,
            'watch_active' => $watchersCount > 0,
            'zoom_active' => $signaling->isZoomed($session->id),
            'watchers_count' => $watchersCount,
            'captured_at' => $capturedAt->toIso8601String(),
        ]);
    }

    /**
     * Sinkronisasi WebRTC Signaling Sisi Siswa (Terima Offer Pengawas & Kirim Answer/ICE).
     */
    public function webrtcStudentSync(Request $request, CbtExam $exam, CbtLiveVideoSignalingService $signaling): JsonResponse
    {
        $user = Auth::user();
        $studentId = (int) Cache::remember("cbt:user_stu_id:{$user->id}", 300, fn () => Student::where('user_id', $user->id)->value('id') ?? 0);

        if ($studentId <= 0) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $session = CbtSession::select(['id', 'status'])
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->first();

        if (! $session || $session->status === 'submitted') {
            return response()->json(['success' => false, 'message' => 'Sesi ujian telah berakhir'], 400);
        }

        $validated = $request->validate([
            'boot_id' => ['required', 'string', 'max:64'],
            'answers' => ['nullable', 'array'],
            'ice_candidates' => ['nullable', 'array'],
        ]);

        $syncPayload = $signaling->pullStudentSync(
            $session->id,
            (string) $validated['boot_id'],
            is_array($validated['answers'] ?? null) ? $validated['answers'] : [],
            is_array($validated['ice_candidates'] ?? null) ? $validated['ice_candidates'] : []
        );

        return response()->json([
            'success' => true,
            'watch_active' => $syncPayload['watch_active'],
            'zoom_active' => $syncPayload['zoom_active'] ?? false,
            'watchers_count' => $syncPayload['watchers_count'],
            'offers' => $syncPayload['offers'],
        ]);
    }

    /**
     * Catat Pelanggaran Keamanan Siswa (Tab Switch, Minimize, Fullscreen Exit).
     */
    public function reportViolation(Request $request, CbtExam $exam): JsonResponse
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return response()->json(['success' => false], 403);
        }

        $session = CbtSession::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $session || $session->status === 'submitted') {
            return response()->json(['success' => false], 400);
        }

        $violationType = $request->input('type', 'tab_switch');
        $description = $request->input('description', 'Membuka tab baru atau aplikasi lain saat ujian');

        // Catat di log pelanggaran
        CbtViolation::create([
            'cbt_session_id' => $session->id,
            'violation_type' => $violationType,
            'description' => $description,
            'violation_time' => now(),
        ]);

        $newCount = $session->violation_count + 1;
        $maxViolations = $exam->max_violations ?? 3;
        $shouldBlock = $exam->enable_security_block && ($newCount >= $maxViolations);

        $session->update([
            'violation_count' => $newCount,
            'is_blocked' => $shouldBlock ? true : $session->is_blocked,
            'status' => $shouldBlock ? 'blocked' : $session->status,
            'blocked_reason' => $shouldBlock ? "Terdeteksi melakukan kecurangan ({$newCount}x pelanggaran: {$description})" : null,
            'blocked_at' => $shouldBlock ? now() : $session->blocked_at,
        ]);

        return response()->json([
            'success' => true,
            'violation_count' => $newCount,
            'max_violations' => $maxViolations,
            'is_blocked' => $shouldBlock,
            'message' => $shouldBlock
                ? '🚫 Ujian Anda telah terblokir otomatis karena terdeteksi beralih tab atau membuka aplikasi lain. Silakan hubungi pengawas ujian untuk membuka blokir.'
                : "⚠️ Peringatan Keamanan ({$newCount}/{$maxViolations}): Dilarang membuka tab baru, beralih jendela, atau meminimalkan browser saat ujian!",
        ]);
    }

    /**
     * Selesaikan Ujian Siswa (Kirim Jawaban Akhir & Tutup Layar Ujian).
     */
    public function finish(Request $request, CbtExam $exam, CbtGradingService $grading): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            return redirect()->route('cbt.student.index');
        }

        $session = CbtSession::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $session) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Sesi ujian tidak ditemukan'], 404);
            }

            return redirect()->route('cbt.student.index');
        }

        $session->update([
            'status' => 'submitted',
            'finished_at' => now(),
            'remaining_seconds' => 0,
            'is_blocked' => false,
        ]);

        // Analisa & nilai otomatis soal Isian Singkat & Esai dengan AI terhadap jawaban guru
        $grading->gradeSessionSubjectiveWithAi($session, allowRemoteApi: ! app()->runningUnitTests());

        // Rekap nilai akhir
        $grading->recalculateSession($session);

        AuditLog::log('CBT_EXAM_FINISHED', 'CbtExam', $exam->id, null, [
            'title' => $exam->title,
            'student' => $student->name,
            'score' => $session->fresh()?->final_grade,
        ]);

        $closeUrl = route('cbt.student.closed', $exam->id);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ujian Anda telah berhasil diselesaikan dan terkirim ke server.',
                'close_url' => $closeUrl,
                'result_url' => route('cbt.student.result', $exam->id),
                'portal_url' => route('cbt.student.index'),
            ]);
        }

        return redirect($closeUrl)
            ->with('success', 'Ujian Anda telah berhasil diselesaikan dan terkirim ke server.');
    }

    /**
     * Layar Penutup Otomatis Setelah Siswa Menyelesaikan / Submit Ujian.
     */
    public function closed(CbtExam $exam): View|RedirectResponse
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        if (! $student) {
            return redirect()->route('cbt.student.index');
        }

        $session = CbtSession::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $session || $session->status !== 'submitted') {
            return redirect()->route('cbt.student.index');
        }

        return view('cbt.student.closed', compact('exam', 'session', 'student'));
    }

    /**
     * Tampilan Hasil / Konfirmasi Selesai Ujian.
     */
    public function result(CbtExam $exam): View
    {
        $user = Auth::user();
        $student = Student::where('user_id', $user->id)->first();

        $session = CbtSession::with(['answers.question'])
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $student?->id)
            ->firstOrFail();

        return view('cbt.student.result', compact('exam', 'session', 'student'));
    }
}
