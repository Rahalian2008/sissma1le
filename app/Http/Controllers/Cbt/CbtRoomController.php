<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\CbtExam;
use App\Models\CbtRoom;
use App\Models\CbtRoomStudent;
use App\Models\CbtSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CbtDocumentService;
use App\Services\CbtLiveVideoSignalingService;
use App\Services\CbtRoomExcelService;
use App\Services\KurnasScoreExcelService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CbtRoomController extends Controller
{
    /**
     * Pastikan hanya Admin, Super Admin (Administrator), Wakasek Kurikulum, atau GTK/Pengawas yang diizinkan.
     */
    protected function requireProctorAccess(): User
    {
        $u = Auth::user();
        if (! $u) {
            abort(401);
        }

        $allowed = $u->isSuperAdmin()
            || $u->isAdmin()
            || $u->isWakasekKurikulum()
            || $u->isKepalaSekolah()
            || $u->hasAnyRole(['guru', 'wali_kelas', 'guru_piket', 'tu', 'staff'])
            || (bool) $u->teacher;

        if (! $allowed) {
            abort(403, 'Akses pengelolaan ruang ujian dan monitoring kamera CBT khusus untuk Administrator, Wakasek Kurikulum, dan Pengawas.');
        }

        return $u;
    }

    /**
     * Menu Master Ruang Ujian & Pengaturan Siswa per Ruang (Mendukung Lintas Kelas X/XI/XII).
     */
    public function index(CbtDocumentService $docService): View
    {
        $this->requireProctorAccess();

        $rooms = CbtRoom::with(['students.schoolClass:id,name,grade'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $allClasses = SchoolClass::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']);
        $allActiveStudents = Student::with('schoolClass:id,name,grade')
            ->where('is_active', true)
            ->orderBy('class_id')
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'class_id']);

        $assignmentsByStudent = CbtRoomStudent::with('room:id,name,code')->get()->keyBy('student_id');
        $assignedStudentIds = $assignmentsByStudent->keys()->all();
        $unassignedStudents = $allActiveStudents->reject(fn (Student $s): bool => in_array($s->id, $assignedStudentIds, true))->values();
        $proctors = $docService->getProctorCandidates();

        return view('cbt.rooms.index', compact(
            'rooms',
            'allClasses',
            'allActiveStudents',
            'assignmentsByStudent',
            'unassignedStudents',
            'proctors'
        ));
    }

    /**
     * Unduh Template Microsoft Excel (.xlsx) Impor Massal Master Ruang Ujian CBT.
     */
    public function downloadExcelTemplate(CbtRoomExcelService $excelService, CbtDocumentService $docService): Response
    {
        $this->requireProctorAccess();

        $existingRooms = CbtRoom::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $proctors = $docService->getProctorCandidates();

        $binary = $excelService->generateRoomImportTemplateXlsx($existingRooms, $proctors);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Import_Ruang_CBT_SIS_SMA1LE.xlsx"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Impor Massal Master Ruang Ujian CBT dari File Microsoft Office Excel (.xlsx/.xls/.csv).
     */
    public function importExcel(
        Request $request,
        CbtRoomExcelService $excelService,
        KurnasScoreExcelService $excelReader
    ): RedirectResponse {
        $this->requireProctorAccess();

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,xls,csv,txt,zip|max:10240',
        ], [
            'import_file.required' => 'Silakan pilih file Microsoft Excel (.xlsx) terlebih dahulu.',
            'import_file.mimes' => 'Format file harus Microsoft Excel (.xlsx/.xls) atau CSV.',
        ]);

        $file = $request->file('import_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv', 'txt'], true)) {
            return back()->with('error', 'Format file tidak didukung. Gunakan file Microsoft Excel (.xlsx / .xls) atau CSV.');
        }

        try {
            $result = $excelService->parseAndImportRooms(
                $file->getRealPath(),
                (string) $file->getClientOriginalName(),
                $excelReader,
                $request->boolean('replace_existing')
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel ruang: '.$e->getMessage());
        }

        if ($result['total'] === 0) {
            $detail = ! empty($result['errors']) ? ' ('.implode(' | ', array_slice($result['errors'], 0, 2)).')' : '';

            return back()->with('error', 'Tidak ada baris ruang valid yang dapat diimpor dari file Excel'.$detail.'. Pastikan kolom "Nama Ruang *" terisi.');
        }

        $deletedInfo = ($result['deleted'] ?? 0) > 0 ? "{$result['deleted']} ruang lama dihapus, " : '';
        $msg = "✅ Impor Master Ruang CBT berhasil: {$deletedInfo}{$result['created']} ruang baru dibuat, {$result['updated']} ruang diperbarui.";
        if (! empty($result['errors'])) {
            $msg .= ' Catatan: '.implode(' | ', array_slice($result['errors'], 0, 3));
        }

        return back()->with('success', $msg);
    }

    /**
     * Buat Master Ruang Ujian Baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->requireProctorAccess();

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'code' => 'nullable|string|max:30|unique:cbt_rooms,code',
            'location' => 'nullable|string|max:120',
            'capacity' => 'required|integer|min:1|max:200',
            'proctor_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);

        $nextOrder = (int) (CbtRoom::max('sort_order') ?? 0) + 1;
        CbtRoom::create([
            'name' => trim($validated['name']),
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'location' => $validated['location'] ?? null,
            'capacity' => (int) $validated['capacity'],
            'proctor_name' => $validated['proctor_name'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        return back()->with('success', "Ruang ujian '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Perbarui Data Ruang Ujian.
     */
    public function update(Request $request, CbtRoom $room): RedirectResponse
    {
        $this->requireProctorAccess();

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'code' => "nullable|string|max:30|unique:cbt_rooms,code,{$room->id}",
            'location' => 'nullable|string|max:120',
            'capacity' => 'required|integer|min:1|max:200',
            'proctor_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);

        $oldName = $room->name;
        $newName = trim($validated['name']);

        $room->update([
            'name' => $newName,
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : null,
            'location' => $validated['location'] ?? null,
            'capacity' => (int) $validated['capacity'],
            'proctor_name' => $validated['proctor_name'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($oldName !== $newName && Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name')) {
            CbtSession::where('room_name', $oldName)->update(['room_name' => $newName]);
        }

        return back()->with('success', "Ruang ujian '{$newName}' berhasil diperbarui.");
    }

    /**
     * Hapus Ruang Ujian.
     */
    public function destroy(CbtRoom $room): RedirectResponse
    {
        $this->requireProctorAccess();

        $name = $room->name;
        $room->roomStudents()->delete();
        $room->delete();

        return back()->with('success', "Ruang ujian '{$name}' berhasil dihapus.");
    }

    /**
     * Tempatkan Siswa ke Ruang Ujian Secara Manual (Mendukung Gabungan Kelas 10, 11, 12).
     */
    public function assignStudents(Request $request, CbtRoom $room): RedirectResponse
    {
        $this->requireProctorAccess();

        $validated = $request->validate([
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
            'sync_room' => 'nullable|boolean',
        ]);

        $studentIds = array_values(array_unique(array_map('intval', $validated['student_ids'] ?? [])));

        if ($request->boolean('sync_room')) {
            $room->roomStudents()
                ->when(! empty($studentIds), fn ($q) => $q->whereNotIn('student_id', $studentIds))
                ->delete();
        }

        $userId = Auth::id();
        foreach ($studentIds as $idx => $studentId) {
            CbtRoomStudent::updateOrCreate(
                ['student_id' => $studentId],
                [
                    'cbt_room_id' => $room->id,
                    'seat_number' => sprintf('%02d', $idx + 1),
                    'assigned_by' => $userId,
                ]
            );
        }

        $this->syncStudentSessionsToRoom($studentIds, $room->name);

        return back()->with('success', 'Berhasil menempatkan '.count($studentIds)." siswa ke {$room->name}.");
    }

    /**
     * Keluarkan Satu Siswa dari Ruang.
     */
    public function removeStudent(CbtRoom $room, Student $student): RedirectResponse
    {
        $this->requireProctorAccess();

        $room->roomStudents()->where('student_id', $student->id)->delete();

        return back()->with('success', "{$student->name} dikeluarkan dari {$room->name}.");
    }

    /**
     * Bagi Siswa ke Beberapa Ruang Secara Otomatis Lintas Kelas / Tingkat (Zig-Zag atau Berurutan).
     */
    public function autoDistribute(Request $request): RedirectResponse
    {
        $this->requireProctorAccess();

        $validated = $request->validate([
            'class_ids' => 'required|array|min:1',
            'class_ids.*' => 'exists:school_classes,id',
            'room_ids' => 'nullable|array',
            'room_ids.*' => 'exists:cbt_rooms,id',
            'create_room_count' => 'nullable|integer|min:0|max:50',
            'capacity' => 'required|integer|min:1|max:200',
            'mode' => 'required|in:zigzag,sequential',
        ]);

        $targetRooms = collect();
        if (! empty($validated['room_ids'])) {
            $targetRooms = CbtRoom::whereIn('id', $validated['room_ids'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        } else {
            $targetRooms = CbtRoom::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        }

        $createCount = (int) ($validated['create_room_count'] ?? 0);
        if ($targetRooms->isEmpty() || $createCount > $targetRooms->count()) {
            $needed = max(1, $createCount, $targetRooms->count());
            for ($i = $targetRooms->count() + 1; $i <= $needed; $i++) {
                $roomName = sprintf('Ruang %02d', $i);
                $newRoom = CbtRoom::firstOrCreate(
                    ['name' => $roomName],
                    [
                        'code' => sprintf('R-%02d', $i),
                        'capacity' => (int) $validated['capacity'],
                        'sort_order' => $i,
                        'is_active' => true,
                    ]
                );
                $targetRooms->push($newRoom);
            }
        }

        // Ambil siswa per kelas terpilih
        $studentsByClass = [];
        foreach ($validated['class_ids'] as $clsId) {
            $list = Student::where('class_id', $clsId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'class_id']);
            if ($list->isNotEmpty()) {
                $studentsByClass[(int) $clsId] = $list->values()->all();
            }
        }

        $orderedStudents = [];
        if ($validated['mode'] === 'zigzag' && count($studentsByClass) > 1) {
            $keys = array_keys($studentsByClass);
            $maxLen = max(array_map('count', $studentsByClass));
            for ($i = 0; $i < $maxLen; $i++) {
                foreach ($keys as $k) {
                    if (isset($studentsByClass[$k][$i])) {
                        $orderedStudents[] = $studentsByClass[$k][$i];
                    }
                }
            }
        } else {
            foreach ($studentsByClass as $list) {
                foreach ($list as $st) {
                    $orderedStudents[] = $st;
                }
            }
        }

        $capacity = (int) $validated['capacity'];
        $roomCount = $targetRooms->count();
        $roomIndex = 0;
        $seatNum = 1;
        $userId = Auth::id();
        $groupedSync = [];

        foreach ($orderedStudents as $student) {
            $room = $targetRooms->values()->get($roomIndex % $roomCount);
            if (! $room) {
                continue;
            }

            CbtRoomStudent::updateOrCreate(
                ['student_id' => $student->id],
                [
                    'cbt_room_id' => $room->id,
                    'seat_number' => sprintf('%02d', $seatNum),
                    'assigned_by' => $userId,
                ]
            );

            $groupedSync[$room->name][] = $student->id;

            $seatNum++;
            if ($seatNum > $capacity && ($roomIndex + 1) < $roomCount) {
                $roomIndex++;
                $seatNum = 1;
            }
        }

        foreach ($groupedSync as $rName => $sIds) {
            $this->syncStudentSessionsToRoom($sIds, $rName);
        }

        return back()->with('success', 'Berhasil membagi '.count($orderedStudents).' siswa lintas kelas ke dalam '.$roomCount.' ruang ujian.');
    }

    /**
     * Sinkronkan Daftar Master Ruang ke Semua Paket Ujian Aktif.
     */
    public function syncToPublishedExams(): RedirectResponse
    {
        $this->requireProctorAccess();

        $roomNames = CbtRoom::where('is_active', true)->orderBy('sort_order')->pluck('name')->values()->all();
        if (empty($roomNames)) {
            return back()->with('error', 'Belum ada ruang ujian master yang dibuat.');
        }

        $publishedExams = CbtExam::whereIn('status', ['published', 'ongoing'])->get();
        foreach ($publishedExams as $exam) {
            $exam->update(['available_rooms' => $roomNames]);
        }

        $assignments = CbtRoomStudent::with('room:id,name')->get();
        $grouped = [];
        foreach ($assignments as $a) {
            if ($a->room) {
                $grouped[$a->room->name][] = $a->student_id;
            }
        }

        foreach ($grouped as $rName => $sIds) {
            $this->syncStudentSessionsToRoom($sIds, $rName);
        }

        return back()->with('success', 'Data Master Ruang ('.count($roomNames).' ruang & '.count($assignments).' siswa) berhasil disinkronkan ke seluruh ujian aktif.');
    }

    /**
     * Live Monitoring Kamera Wajah Berbasis Ruangan (Ruang 1, Ruang 2, Ruang 3, dst. Bukan Per Mapel).
     */
    public function monitor(Request $request): View
    {
        $this->requireProctorAccess();

        $this->syncVirtualRoomsFromActiveSessions();

        $rooms = CbtRoom::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $requestedRoomId = $request->query('room_id');
        if ($requestedRoomId === 'all') {
            $selectedRoomId = null;
        } elseif ($requestedRoomId !== null && is_numeric($requestedRoomId)) {
            $selectedRoomId = (int) $requestedRoomId;
        } else {
            $selectedRoomId = $rooms->first()?->id;
        }

        $initialPayload = $this->buildRoomMonitorPayload($selectedRoomId);

        return view('cbt.rooms.monitor', compact('rooms', 'selectedRoomId', 'initialPayload'));
    }

    /**
     * Pastikan ruang & siswa yang aktif dari sesi ujian terbaca oleh Monitor Kamera Ruang
     * walaupun pengawas belum sempat mengisi Menu Ruang Ujian secara manual.
     */
    protected function syncVirtualRoomsFromActiveSessions(): void
    {
        if (! Schema::hasTable('cbt_rooms') || ! Schema::hasTable('cbt_room_students') || ! Schema::hasTable('cbt_sessions')) {
            return;
        }

        $activeSessions = CbtSession::whereIn('status', ['in_progress', 'blocked', 'submitted'])
            ->get(['student_id', 'room_name']);

        if ($activeSessions->isEmpty()) {
            return;
        }

        $alreadyMappedStudentIds = CbtRoomStudent::pluck('student_id')->flip()->all();
        $unmappedSessions = $activeSessions->filter(
            fn (CbtSession $s): bool => ! isset($alreadyMappedStudentIds[$s->student_id])
        );

        if ($unmappedSessions->isEmpty()) {
            return;
        }

        foreach ($unmappedSessions->unique('student_id') as $sess) {
            $roomName = trim((string) ($sess->room_name ?? ''));
            if ($roomName === '' || $roomName === 'Belum Diatur') {
                $roomName = 'Ruang 01';
            }

            $room = CbtRoom::firstOrCreate(
                ['name' => $roomName],
                [
                    'code' => strtoupper(Str::slug($roomName, '-')),
                    'capacity' => 40,
                    'sort_order' => ((int) CbtRoom::max('sort_order')) + 1,
                    'is_active' => true,
                ]
            );

            $seatNum = (int) CbtRoomStudent::where('cbt_room_id', $room->id)->count() + 1;
            CbtRoomStudent::firstOrCreate(
                ['student_id' => $sess->student_id],
                [
                    'cbt_room_id' => $room->id,
                    'seat_number' => sprintf('%02d', $seatNum),
                ]
            );
        }
    }

    /**
     * Endpoint Batch Signaling WebRTC & Watch Request Pengawas (Mendukung Monitor Ruang & Monitor Ujian).
     */
    public function webrtcProctorSync(Request $request, CbtLiveVideoSignalingService $signaling): JsonResponse
    {
        $this->requireProctorAccess();

        $validated = $request->validate([
            'viewer_id' => ['required', 'string', 'max:64'],
            'watch_session_ids' => ['nullable', 'array', 'max:40'],
            'watch_session_ids.*' => ['integer', 'min:1'],
            'stop_session_ids' => ['nullable', 'array', 'max:50'],
            'stop_session_ids.*' => ['integer', 'min:1'],
            'zoom_session_id' => ['nullable', 'integer', 'min:0'],
            'offers' => ['nullable', 'array'],
            'ice_candidates' => ['nullable', 'array'],
        ]);

        $viewerId = (string) $validated['viewer_id'];
        $stopIds = is_array($validated['stop_session_ids'] ?? null) ? $validated['stop_session_ids'] : [];
        if ($stopIds !== []) {
            $signaling->removeWatcher($viewerId, $stopIds);
        }

        $sessions = $signaling->pullProctorSync(
            $viewerId,
            is_array($validated['watch_session_ids'] ?? null) ? $validated['watch_session_ids'] : [],
            is_array($validated['offers'] ?? null) ? $validated['offers'] : [],
            is_array($validated['ice_candidates'] ?? null) ? $validated['ice_candidates'] : [],
            isset($validated['zoom_session_id']) ? (int) $validated['zoom_session_id'] : null
        );

        return response()->json([
            'success' => true,
            'sessions' => $sessions,
        ]);
    }

    /**
     * Endpoint JSON Polling Kamera & Status Online/Meninggalkan Per Ruang.
     */
    public function monitorFeed(Request $request): JsonResponse
    {
        $this->requireProctorAccess();

        $this->syncVirtualRoomsFromActiveSessions();

        $rawRoomId = $request->query('room_id');
        $roomId = ($rawRoomId !== null && $rawRoomId !== '' && $rawRoomId !== 'all' && is_numeric($rawRoomId))
            ? (int) $rawRoomId
            : null;

        return response()->json($this->buildRoomMonitorPayload($roomId));
    }

    /**
     * Bangun data status kamera dan kehadiran live setiap siswa pada ruangan terpilih (lintas semua mata pelajaran).
     *
     * @return array<string, mixed>
     */
    protected function buildRoomMonitorPayload(?int $selectedRoomId): array
    {
        $allRooms = CbtRoom::with('roomStudents:id,cbt_room_id,student_id')
            ->select(['id', 'name', 'code', 'location', 'proctor_name', 'sort_order'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $targetRooms = $selectedRoomId
            ? $allRooms->where('id', $selectedRoomId)->values()
            : $allRooms;

        $rosters = CbtRoomStudent::with([
            'room:id,name,code,location,proctor_name',
            'student:id,name,nis,class_id',
            'student.schoolClass:id,name,grade',
        ])
            ->select(['id', 'cbt_room_id', 'student_id', 'seat_number'])
            ->whereIn('cbt_room_id', $targetRooms->pluck('id')->all())
            ->orderBy('cbt_room_id')
            ->orderBy('seat_number')
            ->get();

        $allStudentIdsInRooms = CbtRoomStudent::whereIn('cbt_room_id', $allRooms->pluck('id')->all())
            ->pluck('student_id')
            ->all();

        $publishedExamIds = CbtExam::whereIn('status', ['published', 'ongoing'])->pluck('id')->all();

        $sessionsByStudent = CbtSession::with(['exam:id,title,subject_id', 'exam.subject:id,name'])
            ->select([
                'id',
                'cbt_exam_id',
                'student_id',
                'status',
                'is_blocked',
                'is_allowed',
                'violation_count',
                'remaining_seconds',
                'camera_status',
                'last_camera_snapshot_path',
                'last_camera_at',
                'updated_at',
            ])
            ->whereIn('student_id', ! empty($allStudentIdsInRooms) ? $allStudentIdsInRooms : [-1])
            ->where(function ($q) use ($publishedExamIds): void {
                $q->whereIn('status', ['in_progress', 'blocked', 'submitted']);
                if (! empty($publishedExamIds)) {
                    $q->orWhereIn('cbt_exam_id', $publishedExamIds);
                }
            })
            ->orderByDesc('last_camera_at')
            ->orderByDesc('updated_at')
            ->get()
            ->groupBy('student_id');

        $now = now();

        $resolveStudentPresence = function (int $studentId) use ($sessionsByStudent, $now): array {
            $studentSessions = $sessionsByStudent->get($studentId, collect());
            /** @var CbtSession|null $activeSession */
            $activeSession = $studentSessions->firstWhere('is_blocked', true)
                ?? $studentSessions->firstWhere('status', 'in_progress')
                ?? $studentSessions->firstWhere('status', 'submitted')
                ?? $studentSessions->first();

            if (! $activeSession || $activeSession->status === 'not_started') {
                return [
                    'presence_state' => 'offline',
                    'presence_label' => 'Tidak Online',
                    'active_session' => $activeSession,
                    'has_snapshot' => false,
                    'camera_status' => 'inactive',
                    'is_stale' => false,
                    'last_camera_seconds_ago' => null,
                ];
            }

            if ($activeSession->status === 'submitted') {
                $hasSnap = ! empty($activeSession->last_camera_snapshot_path);

                return [
                    'presence_state' => 'submitted',
                    'presence_label' => 'Selesai Ujian',
                    'active_session' => $activeSession,
                    'has_snapshot' => $hasSnap,
                    'camera_status' => $activeSession->camera_status ?? 'inactive',
                    'is_stale' => false,
                    'last_camera_seconds_ago' => $activeSession->last_camera_at ? (int) $activeSession->last_camera_at->diffInSeconds($now) : null,
                ];
            }

            $hasSnap = ! empty($activeSession->last_camera_snapshot_path);
            $secondsAgo = $activeSession->last_camera_at ? (int) $activeSession->last_camera_at->diffInSeconds($now) : null;
            $isStale = $secondsAgo === null || $secondsAgo > 75;
            $camOff = in_array($activeSession->camera_status, ['off', 'denied'], true);

            if ($activeSession->is_blocked) {
                return [
                    'presence_state' => 'away',
                    'presence_label' => 'Meninggalkan / Terblokir',
                    'active_session' => $activeSession,
                    'has_snapshot' => $hasSnap,
                    'camera_status' => $activeSession->camera_status ?? 'off',
                    'is_stale' => $isStale,
                    'last_camera_seconds_ago' => $secondsAgo,
                ];
            }

            if ($camOff || $activeSession->camera_status !== 'active' || $isStale) {
                return [
                    'presence_state' => 'away',
                    'presence_label' => $camOff ? 'Kamera Mati' : 'Meninggalkan / Jeda Sinyal',
                    'active_session' => $activeSession,
                    'has_snapshot' => $hasSnap,
                    'camera_status' => $activeSession->camera_status ?? 'inactive',
                    'is_stale' => $isStale,
                    'last_camera_seconds_ago' => $secondsAgo,
                ];
            }

            return [
                'presence_state' => 'online',
                'presence_label' => 'Online • Kamera Aktif',
                'active_session' => $activeSession,
                'has_snapshot' => $hasSnap,
                'camera_status' => 'active',
                'is_stale' => false,
                'last_camera_seconds_ago' => $secondsAgo,
            ];
        };

        // Hitung ringkasan per ruang untuk tab Ruang 1, Ruang 2, Ruang 3...
        $roomSummaries = $allRooms->map(function (CbtRoom $room) use ($resolveStudentPresence): array {
            $counts = ['total' => 0, 'online' => 0, 'away' => 0, 'submitted' => 0, 'offline' => 0];
            foreach ($room->roomStudents as $rs) {
                $counts['total']++;
                $res = $resolveStudentPresence((int) $rs->student_id);
                $counts[$res['presence_state']]++;
            }

            return [
                'id' => $room->id,
                'name' => $room->name,
                'code' => $room->code,
                'location' => $room->location,
                'proctor_name' => $room->proctor_name,
                'counts' => $counts,
            ];
        })->values()->all();

        $studentsPayload = [];
        $stats = ['total' => 0, 'online' => 0, 'away' => 0, 'submitted' => 0, 'offline' => 0];

        foreach ($rosters as $rs) {
            $student = $rs->student;
            if (! $student) {
                continue;
            }
            $res = $resolveStudentPresence((int) $student->id);
            /** @var CbtSession|null $sess */
            $sess = $res['active_session'];

            $stats['total']++;
            $stats[$res['presence_state']]++;

            $studentsPayload[] = [
                'room_id' => $rs->cbt_room_id,
                'room_name' => $rs->room?->name ?? 'Ruang',
                'seat_number' => $rs->seat_number,
                'student_id' => $student->id,
                'student_name' => $student->name,
                'student_nis' => $student->nis,
                'class_name' => $student->schoolClass?->name ?? '-',
                'grade' => $student->schoolClass?->grade ?? '-',
                'presence_state' => $res['presence_state'],
                'presence_label' => $res['presence_label'],
                'camera_status' => $res['camera_status'],
                'has_snapshot' => $res['has_snapshot'],
                'last_camera_at' => $sess?->last_camera_at?->format('H:i:s'),
                'last_camera_seconds_ago' => $res['last_camera_seconds_ago'],
                'exam_id' => $sess?->cbt_exam_id,
                'session_id' => $sess?->id,
                'exam_title' => $sess?->exam?->title,
                'subject_name' => $sess?->exam?->subject?->name,
                'status' => $sess?->status ?? 'not_started',
                'is_blocked' => (bool) ($sess?->is_blocked ?? false),
                'is_allowed' => (bool) ($sess?->is_allowed ?? true),
                'violation_count' => (int) ($sess?->violation_count ?? 0),
                'remaining_seconds' => (int) ($sess?->remaining_seconds ?? 0),
                'frame_ts' => $sess ? app(CbtLiveVideoSignalingService::class)->getLiveFrameTimestamp($sess->id) : 0,
                'camera_feed_url' => ($sess && $res['has_snapshot'])
                    ? route('cbt.exams.camera_feed', [$sess->cbt_exam_id, $sess->id], false).'?v='.($sess->last_camera_at?->timestamp ?? 0)
                    : null,
            ];
        }

        // Prioritaskan urutan tampilan: meninggalkan/terblokir dulu, lalu online, lalu offline, lalu selesai
        $priority = ['away' => 0, 'online' => 1, 'offline' => 2, 'submitted' => 3];
        usort($studentsPayload, function (array $a, array $b) use ($priority): int {
            $pa = $priority[$a['presence_state']] ?? 9;
            $pb = $priority[$b['presence_state']] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp((string) $a['seat_number'], (string) $b['seat_number']);
        });

        return [
            'success' => true,
            'server_time' => $now->format('H:i:s'),
            'selected_room_id' => $selectedRoomId,
            'webrtc_ice_servers' => config('cbt.webrtc.ice_servers', []),
            'webrtc_max_streams' => (int) config('cbt.webrtc.max_concurrent_streams', 12),
            'live_fallback_interval_ms' => (int) config('cbt.live_stream.fallback_interval_ms', 260),
            'live_zoom_interval_ms' => (int) config('cbt.live_stream.zoom_fallback_interval_ms', 150),
            'stats' => $stats,
            'room_summaries' => $roomSummaries,
            'students' => $studentsPayload,
        ];
    }

    /**
     * Cetak Daftar Hadir Peserta Per Ruangan (Mendukung Berbagai Kelas & Mapel dalam Satu Ruang).
     */
    public function printRoomDaftarHadir(Request $request, CbtDocumentService $docService): View
    {
        $this->requireProctorAccess();
        $data = $this->buildRoomDocumentData($request, $docService);

        return view('cbt.documents.room_daftar_hadir', $data);
    }

    /**
     * Cetak Berita Acara Pelaksanaan Ujian (BAP) Per Ruangan.
     */
    public function printRoomBeritaAcara(Request $request, CbtDocumentService $docService): View
    {
        $this->requireProctorAccess();
        $data = $this->buildRoomDocumentData($request, $docService);

        return view('cbt.documents.room_berita_acara', $data);
    }

    /**
     * Bangun data Daftar Hadir & Berita Acara berbasis Ruangan (lintas kelas dan mata pelajaran).
     *
     * @return array<string, mixed>
     */
    protected function buildRoomDocumentData(Request $request, CbtDocumentService $docService): array
    {
        $rooms = CbtRoom::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $requestedRoomId = $request->filled('room_id') ? (int) $request->query('room_id') : null;
        $selectedRoom = $requestedRoomId
            ? ($rooms->firstWhere('id', $requestedRoomId) ?? CbtRoom::find($requestedRoomId))
            : $rooms->first();

        $selectedExamId = $request->filled('exam_id') ? (int) $request->query('exam_id') : null;
        $isManual = $request->boolean('is_manual');
        $dateInput = trim((string) $request->query('date', ''));
        $targetDate = $dateInput !== '' ? Carbon::parse($dateInput) : now();
        $proctorId = $request->filled('proctor_id') ? (int) $request->query('proctor_id') : null;
        $proctorName = $request->filled('proctor_name') ? trim((string) $request->query('proctor_name')) : null;
        $proctorInfo = $docService->resolveProctorSelection(
            $proctorId,
            $proctorName,
            $selectedRoom?->name,
            $selectedRoom
        );

        $exams = CbtExam::with('subject:id,name')
            ->whereIn('status', ['published', 'ongoing'])
            ->orderBy('title')
            ->get(['id', 'title', 'subject_id', 'duration_minutes', 'exam_type', 'start_time']);

        if ($isManual || ! $selectedRoom) {
            $capacity = max(1, (int) ($selectedRoom?->capacity ?? 30));
            $blankRows = [];
            for ($i = 1; $i <= $capacity; $i++) {
                $blankRows[] = [
                    'no' => $i,
                    'seat_number' => ($selectedRoom?->code ? $selectedRoom->code.'-' : 'R-').sprintf('%02d', $i),
                    'participant_number' => '.........................',
                    'student' => null,
                    'nis' => '...................',
                    'name' => '..................................................................',
                    'class_name' => '............',
                    'subject_name' => '........................',
                    'has_attended' => false,
                    'signature_data' => null,
                    'signed_at' => null,
                ];
            }

            return array_merge([
                'school' => $docService->getSchoolMetadata(),
                'rooms' => $rooms,
                'selectedRoom' => $selectedRoom,
                'exams' => $exams,
                'selectedExamId' => $selectedExamId,
                'selectedExam' => $selectedExamId ? $exams->firstWhere('id', $selectedExamId) : null,
                'targetDate' => $targetDate,
                'is_manual' => $isManual,
                'rows' => $blankRows,
                'absent_students' => [],
                'class_breakdown' => [],
                'subjects_in_room' => [],
                'stats' => [
                    'total' => $selectedRoom ? $capacity : 0,
                    'present' => 0,
                    'absent' => 0,
                    'signed' => 0,
                ],
            ], $proctorInfo);
        }

        $rosters = CbtRoomStudent::with([
            'student:id,name,nis,nisn,class_id',
            'student.schoolClass:id,name,grade',
        ])
            ->where('cbt_room_id', $selectedRoom->id)
            ->orderBy('seat_number')
            ->get();

        $studentIds = $rosters->pluck('student_id')->filter()->values()->all();
        $examPoolIds = $selectedExamId ? [$selectedExamId] : $exams->pluck('id')->all();

        $sessionsByStudent = CbtSession::with(['exam.subject:id,name'])
            ->whereIn('student_id', ! empty($studentIds) ? $studentIds : [-1])
            ->when($selectedExamId, fn ($q) => $q->where('cbt_exam_id', $selectedExamId))
            ->when(! $selectedExamId && ! empty($examPoolIds), function ($q) use ($examPoolIds): void {
                $q->where(function ($sub) use ($examPoolIds): void {
                    $sub->whereIn('cbt_exam_id', $examPoolIds)
                        ->orWhere('attendance_validated', true);
                });
            })
            ->orderByDesc('attendance_validated')
            ->orderByDesc('attendance_signed_at')
            ->orderByDesc('updated_at')
            ->get()
            ->groupBy('student_id');

        $rows = [];
        $absentStudents = [];
        $classStatsMap = [];
        $subjectsInRoom = [];
        $presentCount = 0;
        $signedCount = 0;

        foreach ($rosters as $idx => $roster) {
            $student = $roster->student;
            if (! $student) {
                continue;
            }

            $studentSessions = $sessionsByStudent->get($student->id, collect());
            /** @var CbtSession|null $sess */
            $sess = $studentSessions->firstWhere('attendance_validated', true)
                ?? $studentSessions->firstWhere('status', 'submitted')
                ?? $studentSessions->firstWhere('status', 'in_progress')
                ?? $studentSessions->firstWhere('is_blocked', true)
                ?? $studentSessions->first();

            $hasSigned = $sess && ((bool) ($sess->attendance_validated ?? false) || ! empty($sess->attendance_signature_data));
            $hasAttended = $sess && ($hasSigned || in_array($sess->status, ['in_progress', 'submitted', 'blocked', 'timed_out'], true));

            if ($hasAttended) {
                $presentCount++;
            } else {
                $absentStudents[] = [
                    'student' => $student,
                    'class_name' => $student->schoolClass?->name ?? '-',
                    'seat_number' => $roster->seat_number ?: '-',
                    'subject_name' => $sess?->exam?->subject?->name ?? '-',
                ];
            }

            if ($hasSigned) {
                $signedCount++;
            }

            $className = $student->schoolClass?->name ?? 'Tanpa Kelas';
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

            $subjName = $sess?->exam?->subject?->name ?? ($selectedExamId ? ($exams->firstWhere('id', $selectedExamId)?->subject?->name ?? '-') : '-');
            if ($subjName !== '-') {
                $subjectsInRoom[$subjName] = $subjName;
            }

            $rows[] = [
                'no' => $idx + 1,
                'seat_number' => $roster->seat_number ?: sprintf('%02d', $idx + 1),
                'participant_number' => 'UJN-'.($student->nis ?: $student->id).'-'.($selectedRoom->code ?: 'R'.$selectedRoom->id),
                'student' => $student,
                'class_name' => $className,
                'subject_name' => $subjName,
                'exam_title' => $sess?->exam?->title ?? '-',
                'has_attended' => $hasAttended,
                'is_signed' => $hasSigned,
                'signature_data' => $sess?->attendance_signature_data,
                'signed_at' => $sess?->attendance_signed_at?->format('H:i:s'),
                'session' => $sess,
            ];
        }

        ksort($classStatsMap);

        return array_merge([
            'school' => $docService->getSchoolMetadata(),
            'rooms' => $rooms,
            'selectedRoom' => $selectedRoom,
            'exams' => $exams,
            'selectedExamId' => $selectedExamId,
            'selectedExam' => $selectedExamId ? $exams->firstWhere('id', $selectedExamId) : null,
            'targetDate' => $targetDate,
            'is_manual' => false,
            'rows' => $rows,
            'absent_students' => $absentStudents,
            'class_breakdown' => array_values($classStatsMap),
            'subjects_in_room' => array_values($subjectsInRoom),
            'stats' => [
                'total' => count($rows),
                'present' => $presentCount,
                'absent' => count($absentStudents),
                'signed' => $signedCount,
            ],
        ], $proctorInfo);
    }

    /**
     * Sinkronkan kolom room_name pada CbtSession ujian aktif yang belum selesai.
     *
     * @param  array<int, int>  $studentIds
     */
    protected function syncStudentSessionsToRoom(array $studentIds, string $roomName): void
    {
        if (empty($studentIds) || ! Schema::hasTable('cbt_sessions') || ! Schema::hasColumn('cbt_sessions', 'room_name')) {
            return;
        }

        $publishedExamIds = CbtExam::whereIn('status', ['published', 'ongoing'])->pluck('id')->all();
        if (empty($publishedExamIds)) {
            return;
        }

        CbtSession::whereIn('cbt_exam_id', $publishedExamIds)
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['not_started', 'in_progress', 'blocked'])
            ->update(['room_name' => $roomName]);
    }
}
