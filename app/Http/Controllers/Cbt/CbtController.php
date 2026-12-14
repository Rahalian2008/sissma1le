<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\CbtExam;
use App\Models\CbtExamQuestion;
use App\Models\CbtRoom;
use App\Models\CbtRoomStudent;
use App\Models\CbtSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\CbtAiService;
use App\Services\CbtDocumentService;
use App\Services\CbtGradingService;
use App\Services\CbtLiveVideoSignalingService;
use App\Services\CbtScoreExcelService;
use App\Services\CbtWordQuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CbtController extends Controller
{
    /**
     * Pastikan hanya Administrator, Super Admin, Wakasek Kurikulum, atau Guru/Pengawas yang dapat mengelola & memantau kamera CBT.
     */
    protected function canMonitorOrManageCbt(?User $user = null): bool
    {
        $u = $user ?? Auth::user();
        if (! $u) {
            return false;
        }

        return $u->isSuperAdmin()
            || $u->isAdmin()
            || $u->isWakasekKurikulum()
            || $u->isKepalaSekolah()
            || $u->hasAnyRole(['guru', 'wali_kelas', 'guru_piket', 'tu', 'staff'])
            || (bool) $u->teacher;
    }

    protected function requireProctorAccess(): User
    {
        $u = Auth::user();
        if (! $this->canMonitorOrManageCbt($u)) {
            abort(403, 'Akses pengawasan ruang & kamera wajah CBT hanya diperuntukkan bagi Administrator, Wakasek Kurikulum, dan Pengawas Ujian.');
        }

        return $u;
    }

    /**
     * Dashboard Utama Manajemen Ujian Online (CBT).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        // Jika siswa, arahkan langsung ke portal ujian siswa
        if ($user->isStudent()) {
            return redirect()->route('cbt.student.index');
        }

        $query = CbtExam::with(['subject', 'teacher.user', 'classes'])
            ->withCount(['questions', 'sessions']);

        // Filter berdasarkan peran pengguna
        if ($user->role === 'guru') {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if ($teacher) {
                $query->where('teacher_id', $teacher->id);
            }
        } elseif ($user->role === 'wali_kelas') {
            $homeroomClass = SchoolClass::where('homeroom_teacher_id', $user->teacher?->id)->first();
            if ($homeroomClass) {
                $query->whereHas('classes', function ($q) use ($homeroomClass) {
                    $q->where('school_classes.id', $homeroomClass->id);
                });
            }
        }

        // Filter pencarian & tipe
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('exam_code', 'like', "%{$q}%")
                    ->orWhere('token', 'like', "%{$q}%");
            });
        }

        if ($request->filled('type')) {
            $typeFilter = strtoupper((string) $request->type);
            $aliasMap = [
                'ASESMEN_FORMATIF' => ['ASESMEN_FORMATIF', 'UH'],
                'STS' => ['STS', 'PTS'],
                'SAS' => ['SAS', 'PAS', 'AAS'],
                'SAT' => ['SAT', 'PAT'],
                'PSAJ' => ['PSAJ', 'US'],
                'TKA' => ['TKA'],
                'ANBK' => ['ANBK'],
                'ASESMEN_AWAL' => ['ASESMEN_AWAL', 'DIAGNOSTIK'],
            ];
            $query->whereIn('exam_type', $aliasMap[$typeFilter] ?? [$request->type]);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exams = $query->latest()->paginate(12)->withQueryString();

        $stats = [
            'total_exams' => CbtExam::count(),
            'total_questions' => CbtExamQuestion::count(),
            'active_exams' => CbtExam::whereIn('status', ['published', 'ongoing'])->count(),
            'total_participants' => CbtSession::count(),
            'blocked_participants' => CbtSession::where('is_blocked', true)->count(),
        ];

        return view('cbt.index', compact('exams', 'stats'));
    }

    /**
     * Form Buat Paket Ujian Baru.
     */
    public function create(): View
    {
        $subjects = Subject::orderBy('name')->get();
        $teachers = Teacher::with('user')->get();
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();

        $suggestedCode = 'CBT-'.strtoupper(Str::random(4)).'-'.date('Y');
        $suggestedToken = strtoupper(Str::random(5));

        return view('cbt.exams.create', compact('subjects', 'teachers', 'classes', 'suggestedCode', 'suggestedToken'));
    }

    /**
     * Simpan Paket Ujian Baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'exam_code' => 'required|string|max:50|unique:cbt_exams,exam_code',
            'exam_type' => 'required|string|max:50',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'duration_minutes' => 'required|integer|min:5|max:360',
            'token' => 'nullable|string|max:20',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'pass_percentage' => 'nullable|numeric|min:0|max:100',
            'max_violations' => 'nullable|integer|min:1|max:10',
            'class_ids' => 'required|array',
            'class_ids.*' => 'exists:school_classes,id',
            'ai_score_scale' => 'nullable|in:1_10,1_100',
            'description' => 'nullable|string',
        ]);

        $roomsInput = trim((string) $request->input('rooms_text', ''));
        $availableRooms = ! empty($roomsInput)
            ? array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $roomsInput)))))
            : ['Ruang 01'];

        $exam = CbtExam::create([
            'title' => $validated['title'],
            'exam_code' => strtoupper($validated['exam_code']),
            'exam_type' => $validated['exam_type'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $validated['teacher_id'] ?? Auth::user()->teacher?->id,
            'duration_minutes' => $validated['duration_minutes'],
            'token' => strtoupper((string) (($validated['token'] ?? null) ?: Str::random(5))),
            'require_token' => $request->boolean('require_token'),
            'available_rooms' => $availableRooms,
            'start_time' => $validated['start_time'] ?? now(),
            'end_time' => $validated['end_time'] ?? now()->addDays(7),
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
            'show_result_to_student' => $request->boolean('show_result_to_student'),
            'enable_security_block' => $request->boolean('enable_security_block', true),
            'enable_camera' => $request->boolean('enable_camera', true),
            'enable_attendance_signature' => $request->has('enable_attendance_signature') ? $request->boolean('enable_attendance_signature') : true,
            'max_violations' => $validated['max_violations'] ?? 3,
            'enable_geofence' => $request->boolean('enable_geofence', true),
            'geofence_latitude' => $request->filled('geofence_latitude') ? (float) $request->geofence_latitude : null,
            'geofence_longitude' => $request->filled('geofence_longitude') ? (float) $request->geofence_longitude : null,
            'geofence_radius' => $request->filled('geofence_radius') ? (int) $request->geofence_radius : 100,
            'pass_percentage' => $validated['pass_percentage'] ?? 75.00,
            'ai_score_scale' => $validated['ai_score_scale'] ?? '1_10',
            'status' => 'published',
            'description' => $validated['description'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $exam->classes()->sync($validated['class_ids']);

        return redirect()->route('cbt.exams.show', $exam->id)
            ->with('success', "Paket ujian '{$exam->title}' berhasil dibuat. Silakan tambahkan butir soal dan atur siswa per ruang ujian.");
    }

    /**
     * Detail Paket Ujian & Manajer Soal serta Ruang Ujian.
     */
    public function show(CbtExam $exam, CbtDocumentService $docService): View
    {
        $exam->load(['subject', 'teacher.user', 'classes.students', 'questions']);
        $sessions = $exam->sessions()->with(['student.schoolClass'])->get();
        $availableRooms = $docService->getAvailableRooms($exam);
        $allClasses = SchoolClass::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']);
        $allStudents = Student::with('schoolClass:id,name')
            ->where('is_active', true)
            ->orderBy('class_id')
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'class_id']);
        $sessionsByStudent = $sessions->keyBy('student_id');
        $proctors = $docService->getProctorCandidates();

        return view('cbt.exams.show', compact(
            'exam',
            'sessions',
            'availableRooms',
            'allClasses',
            'allStudents',
            'sessionsByStudent',
            'proctors'
        ));
    }

    /**
     * Form Edit Ujian.
     */
    public function edit(CbtExam $exam): View
    {
        $subjects = Subject::orderBy('name')->get();
        $teachers = Teacher::with('user')->get();
        $classes = SchoolClass::orderBy('grade')->orderBy('name')->get();

        return view('cbt.exams.edit', compact('exam', 'subjects', 'teachers', 'classes'));
    }

    /**
     * Update Paket Ujian.
     */
    public function update(Request $request, CbtExam $exam): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'exam_code' => "required|string|max:50|unique:cbt_exams,exam_code,{$exam->id}",
            'exam_type' => 'required|string|max:50',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'duration_minutes' => 'required|integer|min:5|max:360',
            'token' => 'nullable|string|max:20',
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'pass_percentage' => 'nullable|numeric|min:0|max:100',
            'max_violations' => 'nullable|integer|min:1|max:10',
            'class_ids' => 'required|array',
            'class_ids.*' => 'exists:school_classes,id',
            'ai_score_scale' => 'nullable|in:1_10,1_100',
            'status' => 'required|in:draft,published,ongoing,archived',
            'description' => 'nullable|string',
        ]);

        $exam->update([
            'title' => $validated['title'],
            'exam_code' => strtoupper($validated['exam_code']),
            'exam_type' => $validated['exam_type'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $validated['teacher_id'] ?? $exam->teacher_id,
            'duration_minutes' => $validated['duration_minutes'],
            'token' => strtoupper((string) (($validated['token'] ?? null) ?: $exam->token)),
            'require_token' => $request->boolean('require_token'),
            'start_time' => $validated['start_time'] ?? $exam->start_time,
            'end_time' => $validated['end_time'] ?? $exam->end_time,
            'randomize_questions' => $request->boolean('randomize_questions'),
            'randomize_options' => $request->boolean('randomize_options'),
            'show_result_to_student' => $request->boolean('show_result_to_student'),
            'enable_security_block' => $request->boolean('enable_security_block'),
            'enable_camera' => $request->boolean('enable_camera'),
            'enable_attendance_signature' => $request->has('enable_attendance_signature') ? $request->boolean('enable_attendance_signature') : (bool) ($exam->enable_attendance_signature ?? true),
            'max_violations' => $validated['max_violations'] ?? 3,
            'enable_geofence' => $request->boolean('enable_geofence'),
            'geofence_latitude' => $request->filled('geofence_latitude') ? (float) $request->geofence_latitude : null,
            'geofence_longitude' => $request->filled('geofence_longitude') ? (float) $request->geofence_longitude : null,
            'geofence_radius' => $request->filled('geofence_radius') ? (int) $request->geofence_radius : 100,
            'pass_percentage' => $validated['pass_percentage'] ?? 75.00,
            'ai_score_scale' => $validated['ai_score_scale'] ?? ($exam->ai_score_scale ?? '1_10'),
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
        ]);

        $exam->classes()->sync($validated['class_ids']);

        return redirect()->route('cbt.exams.show', $exam->id)
            ->with('success', 'Konfigurasi ujian berhasil diperbarui.');
    }

    /**
     * Hapus Paket Ujian.
     */
    public function destroy(CbtExam $exam): RedirectResponse
    {
        $exam->classes()->detach();
        $exam->questions()->delete();
        $exam->sessions()->delete();
        $exam->delete();

        return redirect()->route('cbt.index')
            ->with('success', 'Paket ujian berhasil dihapus.');
    }

    /**
     * Download Template Format Import Soal (CSV).
     */
    public function downloadWordTemplate(CbtWordQuestionService $wordService): Response
    {
        $binary = $wordService->generateWordTemplateBinary();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="Template_Import_Soal_CBT_SIS_SMA1LE.docx"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_import_soal_cbt.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'question_type',
                'question_text',
                'stimulus',
                'option_a',
                'option_b',
                'option_c',
                'option_d',
                'option_e',
                'correct_answer',
                'score_weight',
                'cognitive_level',
                'difficulty_level',
                'explanation',
                'learning_objective',
                'indicator',
            ]);

            // Contoh Soal 1: Matematika (LaTeX KaTeX)
            fputcsv($handle, [
                'multiple_choice',
                'Tentukan himpunan penyelesaian dari persamaan kuadrat $x^2 - 5x + 6 = 0$!',
                'Disajikan persamaan kuadrat aljabar',
                'x = 2 atau x = 3',
                'x = -2 atau x = -3',
                'x = 1 atau x = 6',
                'x = -1 atau x = -6',
                'x = 0 atau x = 5',
                'A',
                '1.0',
                'L2',
                'sedang',
                'Faktorisasi $(x-2)(x-3)=0$, sehingga $x=2$ atau $x=3$.',
                'Persamaan Kuadrat',
                'Peserta didik dapat menentukan akar persamaan kuadrat',
            ]);

            // Contoh Soal 2: Kimia (mhchem)
            fputcsv($handle, [
                'multiple_choice',
                'Pada reaksi kimia $\\ce{2H2 + O2 -> 2H2O}$, berapakah perbandingan volume gas hidrogen terhadap oksigen pada suhu dan tekanan yang sama?',
                'Hukum Perbandingan Volume Gay-Lussac',
                '2 : 1',
                '1 : 2',
                '1 : 1',
                '2 : 3',
                '3 : 2',
                'A',
                '1.0',
                'L2',
                'sedang',
                'Koefisien reaksi menyatakan perbandingan volume gas: 2 volume H2 bereaksi dengan 1 volume O2.',
                'Stoikiometri Gas',
                'Menentukan perbandingan volume gas reaksi kimia',
            ]);

            // Contoh Soal 3: Fisika
            fputcsv($handle, [
                'multiple_choice',
                'Gelombang elektromagnetik memiliki panjang gelombang $\\lambda = 500\\text{ nm}$. Berapakah frekuensi gelombang tersebut jika cepat rambat cahaya $c = 3 \\times 10^8\\text{ m/s}$?',
                'Konsep Gelombang Elektromagnetik',
                '$6 \\times 10^{14}\\text{ Hz}$',
                '$3 \\times 10^{14}\\text{ Hz}$',
                '$1.5 \\times 10^{14}\\text{ Hz}$',
                '$5 \\times 10^{14}\\text{ Hz}$',
                '$6 \\times 10^{15}\\text{ Hz}$',
                'A',
                '1.5',
                'L3',
                'sukar',
                '$f = \\frac{c}{\\lambda} = \\frac{3 \\times 10^8}{500 \\times 10^{-9}} = 6 \\times 10^{14}\\text{ Hz}$',
                'Gelombang Cahaya',
                'Menghitung frekuensi gelombang berdasarkan panjang gelombang',
            ]);

            // Contoh Soal 4: Biologi (Genetika)
            fputcsv($handle, [
                'multiple_choice',
                'Pada persilangan dihibrid ercis berbiji bulat kuning (BbKk) dengan sesamanya, persentase kemungkinan fenotipe bulat hijau adalah...',
                'Hukum Mendel II',
                '18.75% (3/16)',
                '56.25% (9/16)',
                '6.25% (1/16)',
                '25.00% (4/16)',
                '50.00% (8/16)',
                'A',
                '1.0',
                'L2',
                'sedang',
                'Rasio fenotipe F2 dihibrid adalah 9:3:3:1. Bagian bulat hijau adalah 3/16 atau 18.75%.',
                'Pewarisan Sifat',
                'Menghitung persentase fenotipe keturunan persilangan dihibrid',
            ]);

            // Contoh Soal 5: Isian Singkat
            fputcsv($handle, [
                'short_answer',
                'Zat hijau daun pada tumbuhan yang berfungsi menyerap energi cahaya matahari untuk fotosintesis disebut...',
                'Fisiologi Tumbuhan',
                '',
                '',
                '',
                '',
                '',
                'Klorofil',
                '1.0',
                'L1',
                'mudah',
                'Klorofil adalah pigmen fotosintesis.',
                'Fotosintesis',
                'Menyebutkan organel/pigmen fotosintesis',
            ]);

            // Contoh Soal 6: Uraian / Esai
            fputcsv($handle, [
                'essay',
                'Jelaskan perbedaan mendasar antara pembelahan sel secara mitosis dan meiosis beserta fungsinya bagi organisme!',
                'Pembelahan Sel',
                '',
                '',
                '',
                '',
                '',
                'Mitosis: menghasilkan 2 sel anak identik diploid (2n) untuk pertumbuhan & regenerasi. Meiosis: menghasilkan 4 sel anak haploid (n) untuk gametogenesis.',
                '2.0',
                'L3',
                'sukar',
                'Kriteria penilaian mencakup jumlah sel anak, sifat kromosom, dan tujuan biologis.',
                'Pembelahan Sel',
                'Menganalisis perbedaan mitosis dan meiosis',
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Tambah Butir Soal Baru (Entri Manual).
     */
    public function storeQuestion(Request $request, CbtExam $exam): RedirectResponse
    {
        $validated = $request->validate([
            'question_type' => 'required|in:multiple_choice,complex_multiple_choice,true_false,matching,short_answer,essay',
            'stimulus' => 'nullable|string',
            'question_text' => 'required|string',
            'score_weight' => 'required|numeric|min:0.1',
            'learning_objective' => 'nullable|string',
            'indicator' => 'nullable|string',
            'cognitive_level' => 'required|in:L1,L2,L3',
            'difficulty_level' => 'required|in:mudah,sedang,sukar',
            'question_image' => 'nullable|image|max:5120',
            'short_correct_answer' => 'required_if:question_type,short_answer|nullable|string',
            'essay_rubric' => 'required_if:question_type,essay|nullable|string',
        ], [
            'short_correct_answer.required_if' => 'Kunci jawaban guru wajib diisi untuk soal Isian Singkat sebagai acuan analisis AI.',
            'essay_rubric.required_if' => 'Jawaban / pedoman penskoran guru wajib diisi untuk soal Esai sebagai acuan analisis AI.',
        ]);

        $mediaPath = null;
        if ($request->hasFile('question_image')) {
            $mediaPath = $request->file('question_image')->store('cbt_questions', 'public');
        } elseif ($request->filled('existing_media_path')) {
            $mediaPath = $request->input('existing_media_path');
        }

        $options = null;
        $correctAnswer = null;

        switch ($validated['question_type']) {
            case 'multiple_choice':
                $options = [
                    'A' => $request->input('option_a', ''),
                    'B' => $request->input('option_b', ''),
                    'C' => $request->input('option_c', ''),
                    'D' => $request->input('option_d', ''),
                    'E' => $request->input('option_e', ''),
                ];
                $correctAnswer = $request->input('mc_correct_answer', 'A');
                break;

            case 'complex_multiple_choice':
                $opts = $request->input('cmc_options', []);
                $options = is_array($opts) ? $opts : [];
                $correctAnswer = $request->input('cmc_correct_answer', []);
                break;

            case 'true_false':
                $statements = $request->input('tf_statements', []);
                $keys = $request->input('tf_keys', []);
                $formattedOpts = [];
                $formattedKeys = [];
                foreach ($statements as $idx => $st) {
                    $sid = 'S'.($idx + 1);
                    $formattedOpts[] = ['id' => $sid, 'statement' => $st];
                    $formattedKeys[] = ['id' => $sid, 'is_true' => ! empty($keys[$idx])];
                }
                $options = $formattedOpts;
                $correctAnswer = $formattedKeys;
                break;

            case 'matching':
                $premises = $request->input('match_premises', []);
                $responses = $request->input('match_responses', []);
                $pairs = $request->input('match_pairs', []);
                $options = [
                    'premises' => array_map(fn ($p, $idx) => ['id' => $idx + 1, 'text' => $p], $premises, array_keys($premises)),
                    'responses' => array_map(fn ($r, $idx) => ['id' => chr(65 + $idx), 'text' => $r], $responses, array_keys($responses)),
                ];
                $correctAnswer = [];
                foreach ($pairs as $pid => $rid) {
                    $correctAnswer[] = ['premise_id' => (int) $pid, 'response_id' => $rid];
                }
                break;

            case 'short_answer':
                $options = null;
                $correctAnswer = trim($request->input('short_correct_answer', ''));
                break;

            case 'essay':
                $options = null;
                $correctAnswer = $request->input('essay_rubric', '');
                break;
        }

        $nextNum = ($exam->questions()->max('question_number') ?? 0) + 1;

        $exam->questions()->create([
            'question_number' => $nextNum,
            'question_type' => $validated['question_type'],
            'stimulus' => $validated['stimulus'] ?? null,
            'media_path' => $mediaPath,
            'question_text' => $validated['question_text'],
            'options' => $options,
            'correct_answer' => $correctAnswer,
            'explanation' => $request->input('explanation'),
            'score_weight' => $validated['score_weight'],
            'learning_objective' => $validated['learning_objective'] ?? null,
            'indicator' => $validated['indicator'] ?? null,
            'cognitive_level' => $validated['cognitive_level'],
            'difficulty_level' => $validated['difficulty_level'],
        ]);

        return redirect()->route('cbt.exams.show', $exam->id)
            ->with('success', 'Butir soal baru berhasil ditambahkan.');
    }

    /**
     * Hapus Butir Soal.
     */
    public function destroyQuestion(CbtExam $exam, CbtExamQuestion $question): RedirectResponse
    {
        $question->delete();

        // Susun ulang penomoran soal
        $questions = $exam->questions()->orderBy('question_number')->get();
        foreach ($questions as $idx => $q) {
            $q->update(['question_number' => $idx + 1]);
        }

        return redirect()->route('cbt.exams.show', $exam->id)
            ->with('success', 'Soal berhasil dihapus.');
    }

    /**
     * Generate Soal Otomatis Berbasis AI (Gemini).
     */
    public function generateAi(Request $request, CbtExam $exam, CbtAiService $aiService): RedirectResponse
    {
        $request->validate([
            'topic' => 'required|string|max:255',
            'count' => 'required|integer|min:1|max:20',
            'question_types' => 'required|array',
            'cognitive_focus' => 'nullable|string',
            'additional_notes' => 'nullable|string',
        ]);

        $subjectName = $exam->subject?->name ?? 'Mata Pelajaran';
        $gradeName = $exam->classes->first()?->grade ?? 'X';

        $generated = $aiService->generateQuestions([
            'subject' => $subjectName,
            'grade' => "Kelas {$gradeName}",
            'topic' => $request->topic,
            'question_types' => $request->question_types,
            'count' => (int) $request->count,
            'cognitive_focus' => $request->cognitive_focus ?? 'Campuran L1, L2, L3 (HOTS)',
            'additional_notes' => $request->additional_notes,
        ]);

        $startNum = ($exam->questions()->max('question_number') ?? 0) + 1;
        $savedCount = 0;

        foreach ($generated as $idx => $qData) {
            $exam->questions()->create([
                'question_number' => $startNum + $idx,
                'question_type' => $qData['question_type'] ?? 'multiple_choice',
                'stimulus' => $qData['stimulus'] ?? null,
                'question_text' => $qData['question_text'] ?? '',
                'options' => $qData['options'] ?? null,
                'correct_answer' => $qData['correct_answer'] ?? null,
                'explanation' => $qData['explanation'] ?? null,
                'score_weight' => $qData['score_weight'] ?? 1.0,
                'learning_objective' => $qData['learning_objective'] ?? $request->topic,
                'indicator' => $qData['indicator'] ?? null,
                'cognitive_level' => $qData['cognitive_level'] ?? 'L2',
                'difficulty_level' => $qData['difficulty_level'] ?? 'sedang',
            ]);
            $savedCount++;
        }

        return redirect()->route('cbt.exams.show', $exam->id)
            ->with('success', "✨ AI berhasil men-generate dan menambahkan {$savedCount} butir soal ke dalam paket ujian!");
    }

    /**
     * Import Soal dari Microsoft Word (.docx), CSV, atau JSON.
     */
    public function importQuestions(Request $request, CbtExam $exam, CbtWordQuestionService $wordService): RedirectResponse
    {
        $request->validate([
            'import_file' => 'nullable|file|mimes:docx,zip,csv,txt|max:20480',
            'import_data' => 'nullable|string',
        ]);

        $items = [];
        $importStats = null;
        $importErrors = [];

        if ($request->hasFile('import_file')) {
            $file = $request->file('import_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());

            if (! in_array($ext, ['docx', 'csv', 'txt'], true)) {
                return back()->with('error', 'Format berkas tidak didukung. Gunakan file Microsoft Word (.docx), .csv, atau .txt.');
            }

            if ($ext === 'docx') {
                try {
                    $parsed = $wordService->parseDocxUpload($file->getRealPath(), $exam->id);
                    $items = $parsed['questions'];
                    $importErrors = $parsed['errors'];
                    $importStats = $parsed['stats'];
                } catch (\Throwable $e) {
                    return back()->with('error', 'Gagal membaca file Word (.docx): '.$e->getMessage());
                }
            } else {
                $handle = fopen($file->getRealPath(), 'r');
                if ($handle !== false) {
                    $header = fgetcsv($handle);
                    if ($header !== false) {
                        $cleanHeader = array_map(function ($col) {
                            return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $col)));
                        }, $header);

                        while (($row = fgetcsv($handle)) !== false) {
                            if (empty($row) || (count($row) === 1 && empty($row[0]))) {
                                continue;
                            }
                            $rowAssoc = [];
                            foreach ($cleanHeader as $idx => $key) {
                                $rowAssoc[$key] = $row[$idx] ?? '';
                            }

                            $type = $rowAssoc['question_type'] ?? 'multiple_choice';
                            $qText = $rowAssoc['question_text'] ?? '';
                            if (empty($qText)) {
                                continue;
                            }

                            $options = null;
                            $correctAnswer = $rowAssoc['correct_answer'] ?? null;

                            if ($type === 'multiple_choice') {
                                $options = [
                                    'A' => $rowAssoc['option_a'] ?? '',
                                    'B' => $rowAssoc['option_b'] ?? '',
                                    'C' => $rowAssoc['option_c'] ?? '',
                                    'D' => $rowAssoc['option_d'] ?? '',
                                    'E' => $rowAssoc['option_e'] ?? '',
                                ];
                            } elseif ($type === 'complex_multiple_choice') {
                                $options = array_filter([
                                    'A' => $rowAssoc['option_a'] ?? '',
                                    'B' => $rowAssoc['option_b'] ?? '',
                                    'C' => $rowAssoc['option_c'] ?? '',
                                    'D' => $rowAssoc['option_d'] ?? '',
                                    'E' => $rowAssoc['option_e'] ?? '',
                                ]);
                                if (is_string($correctAnswer)) {
                                    $correctAnswer = array_map('trim', explode(',', $correctAnswer));
                                }
                            }

                            $items[] = [
                                'question_type' => $type,
                                'stimulus' => ! empty($rowAssoc['stimulus']) ? $rowAssoc['stimulus'] : null,
                                'question_text' => $qText,
                                'options' => $options,
                                'correct_answer' => $correctAnswer,
                                'score_weight' => ! empty($rowAssoc['score_weight']) ? (float) $rowAssoc['score_weight'] : 1.0,
                                'learning_objective' => $rowAssoc['learning_objective'] ?? null,
                                'indicator' => $rowAssoc['indicator'] ?? null,
                                'cognitive_level' => in_array(strtoupper($rowAssoc['cognitive_level'] ?? ''), ['L1', 'L2', 'L3']) ? strtoupper($rowAssoc['cognitive_level']) : 'L2',
                                'difficulty_level' => in_array(strtolower($rowAssoc['difficulty_level'] ?? ''), ['mudah', 'sedang', 'sukar']) ? strtolower($rowAssoc['difficulty_level']) : 'sedang',
                                'explanation' => $rowAssoc['explanation'] ?? null,
                            ];
                        }
                    }
                    fclose($handle);
                }
            }
        } elseif ($request->filled('import_data')) {
            $raw = trim($request->import_data);
            $decoded = json_decode($raw, true);

            if (! is_array($decoded)) {
                return back()->with('error', 'Format data tidak valid. Pastikan data berformat JSON sesuai template.');
            }

            $items = isset($decoded['questions']) && is_array($decoded['questions']) ? $decoded['questions'] : $decoded;
        } else {
            return back()->with('error', 'Silakan pilih file Microsoft Word (.docx) atau CSV untuk mengimpor soal.');
        }

        if (empty($items)) {
            $errText = $importErrors !== []
                ? implode(' | ', array_slice($importErrors, 0, 3))
                : 'Tidak ada butir soal yang valid ditemukan. Pastikan format mengikuti Template Word (.docx).';

            return back()->with('error', $errText);
        }

        $startNum = ($exam->questions()->max('question_number') ?? 0) + 1;
        $count = 0;

        foreach ($items as $idx => $item) {
            if (empty($item['question_text'])) {
                continue;
            }
            $qType = $item['question_type'] ?? 'multiple_choice';
            $cAns = $item['correct_answer'] ?? null;
            if (in_array($qType, ['short_answer', 'essay'], true) && trim((string) (is_array($cAns) ? implode('', $cAns) : $cAns)) === '') {
                $importErrors[] = 'Soal #'.($idx + 1).' ('.$qType.') dilewati karena belum memiliki Jawaban Guru.';

                continue;
            }

            $exam->questions()->create([
                'question_number' => $startNum + $count,
                'question_type' => $qType,
                'stimulus' => $item['stimulus'] ?? null,
                'media_path' => $item['media_path'] ?? null,
                'question_text' => $item['question_text'],
                'options' => $item['options'] ?? null,
                'correct_answer' => $cAns,
                'explanation' => $item['explanation'] ?? null,
                'score_weight' => $item['score_weight'] ?? 1.0,
                'learning_objective' => $item['learning_objective'] ?? null,
                'indicator' => $item['indicator'] ?? null,
                'cognitive_level' => $item['cognitive_level'] ?? 'L2',
                'difficulty_level' => $item['difficulty_level'] ?? 'sedang',
            ]);
            $count++;
        }

        if ($count === 0) {
            return back()->with('error', $importErrors !== [] ? implode(' | ', $importErrors) : 'Tidak ada soal valid yang berhasil diimpor.');
        }

        $details = [];
        if (is_array($importStats)) {
            if ($importStats['images'] > 0) {
                $details[] = "{$importStats['images']} gambar";
            }
            if ($importStats['formulas'] > 0) {
                $details[] = "{$importStats['formulas']} rumus Word";
            }
            if ($importStats['arabic_blocks'] > 0) {
                $details[] = "{$importStats['arabic_blocks']} soal teks Arab/Al-Qur'an";
            }
        }
        $extraInfo = $details !== [] ? ' (terdeteksi '.implode(', ', $details).')' : '';
        $warnText = $importErrors !== [] ? ' Catatan dilewati: '.implode(' | ', array_slice($importErrors, 0, 2)) : '';

        return redirect()->route('cbt.exams.show', $exam->id)
            ->with('success', "✨ Berhasil mengimpor {$count} butir soal ke dalam paket ujian{$extraInfo}!{$warnText}");
    }

    /**
     * Live Monitoring Ujian & Kamera Wajah Peserta untuk Admin, Wakasek Kurikulum & Pengawas.
     */
    public function monitor(Request $request, CbtExam $exam, CbtDocumentService $docService): View
    {
        $this->requireProctorAccess();
        $exam->load(['classes', 'subject']);
        $availableRooms = $docService->getAvailableRooms($exam);
        $selectedRoom = trim((string) $request->query('room', ''));

        $sessions = $exam->sessions()
            ->with(['student.schoolClass', 'violations'])
            ->latest('updated_at')
            ->get();

        $stats = [
            'total' => $sessions->count(),
            'in_progress' => $sessions->where('status', 'in_progress')->count(),
            'submitted' => $sessions->where('status', 'submitted')->count(),
            'blocked' => $sessions->where('is_blocked', true)->count(),
            'not_started' => $sessions->where('status', 'not_started')->count(),
            'camera_active' => $sessions->where('camera_status', 'active')->count(),
            'camera_off' => $sessions->where('status', 'in_progress')->whereIn('camera_status', ['off', 'denied'])->count(),
        ];

        return view('cbt.exams.monitor', compact('exam', 'sessions', 'stats', 'availableRooms', 'selectedRoom'));
    }

    /**
     * Endpoint JSON Polling Kamera Proctoring & Status Peserta Real-Time.
     */
    public function monitorFeed(Request $request, CbtExam $exam): JsonResponse
    {
        $this->requireProctorAccess();
        $selectedRoom = trim((string) $request->query('room', ''));

        $sessionsQuery = $exam->sessions()
            ->select([
                'id',
                'cbt_exam_id',
                'student_id',
                'room_name',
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
            ->with(['student:id,name,nis,class_id', 'student.schoolClass:id,name'])
            ->orderByDesc('last_camera_at')
            ->latest('updated_at');

        if ($selectedRoom !== '') {
            $sessionsQuery->where('room_name', $selectedRoom);
        }

        $sessions = $sessionsQuery->get();
        $now = now();

        $signaling = app(CbtLiveVideoSignalingService::class);

        $mapped = $sessions->map(function (CbtSession $s) use ($exam, $now, $signaling): array {
            $hasSnapshot = ! empty($s->last_camera_snapshot_path);
            $secondsAgo = $s->last_camera_at ? (int) $s->last_camera_at->diffInSeconds($now) : null;
            $isStale = $s->status === 'in_progress' && ($secondsAgo === null || $secondsAgo > 75);

            return [
                'id' => $s->id,
                'student_name' => $s->student?->name ?? 'Siswa #'.$s->student_id,
                'student_nis' => $s->student?->nis ?? '-',
                'class_name' => $s->student?->schoolClass?->name ?? '-',
                'room_name' => $s->room_name ?? 'Ruang 01',
                'status' => $s->status,
                'is_blocked' => (bool) $s->is_blocked,
                'is_allowed' => (bool) $s->is_allowed,
                'violation_count' => (int) $s->violation_count,
                'remaining_seconds' => (int) ($s->remaining_seconds ?? 0),
                'camera_status' => $s->camera_status ?? 'inactive',
                'has_snapshot' => $hasSnapshot,
                'is_camera_stale' => $isStale,
                'last_camera_at' => $s->last_camera_at?->format('H:i:s'),
                'last_camera_seconds_ago' => $secondsAgo,
                'frame_ts' => $signaling->getLiveFrameTimestamp($s->id),
                'camera_feed_url' => route('cbt.exams.camera_feed', [$exam->id, $s->id], false).'?v='.($s->last_camera_at?->timestamp ?? 0),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'server_time' => $now->format('H:i:s'),
            'webrtc_ice_servers' => config('cbt.webrtc.ice_servers', []),
            'webrtc_max_streams' => (int) config('cbt.webrtc.max_concurrent_streams', 12),
            'live_fallback_interval_ms' => (int) config('cbt.live_stream.fallback_interval_ms', 260),
            'live_zoom_interval_ms' => (int) config('cbt.live_stream.zoom_fallback_interval_ms', 150),
            'stats' => [
                'total' => $sessions->count(),
                'in_progress' => $sessions->where('status', 'in_progress')->count(),
                'submitted' => $sessions->where('status', 'submitted')->count(),
                'blocked' => $sessions->where('is_blocked', true)->count(),
                'not_started' => $sessions->where('status', 'not_started')->count(),
                'camera_active' => $sessions->where('camera_status', 'active')->count(),
                'camera_off' => $sessions->where('status', 'in_progress')->whereIn('camera_status', ['off', 'denied'])->count(),
            ],
            'sessions' => $mapped,
        ]);
    }

    /**
     * Sajikan Snapshot / Frame Stream Terbaru Kamera Wajah Siswa (Mendukung ETag 304 & WebP/JPEG Cepat).
     */
    public function cameraFeed(Request $request, CbtExam $exam, CbtSession $session, CbtLiveVideoSignalingService $signaling): BinaryFileResponse|Response
    {
        $this->requireProctorAccess();
        if ((int) $session->cbt_exam_id !== (int) $exam->id) {
            abort(404);
        }

        $frameTs = $signaling->getLiveFrameTimestamp($session->id);
        $etag = $frameTs > 0 ? "\"cbt-f-{$session->id}-{$frameTs}\"" : null;
        if ($etag !== null && trim((string) $request->header('If-None-Match', '')) === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        }

        if (! empty($session->last_camera_snapshot_path) && Storage::disk('local')->exists($session->last_camera_snapshot_path)) {
            $binary = Storage::disk('local')->get($session->last_camera_snapshot_path);
            if ($binary !== null && $binary !== '') {
                $isWebp = strlen($binary) >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP';
                $headers = [
                    'Content-Type' => $isWebp ? 'image/webp' : 'image/jpeg',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                ];
                if ($etag !== null) {
                    $headers['ETag'] = $etag;
                }

                return response($binary, 200, $headers);
            }
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="240" viewBox="0 0 320 240">'
            .'<rect width="320" height="240" fill="#0f172a"/>'
            .'<text x="50%" y="46%" dominant-baseline="middle" text-anchor="middle" fill="#64748b" font-family="sans-serif" font-size="14" font-weight="bold">KAMERA BELUM AKTIF</text>'
            .'<text x="50%" y="58%" dominant-baseline="middle" text-anchor="middle" fill="#475569" font-family="sans-serif" font-size="11">Menunggu siswa menyalakan kamera</text>'
            .'</svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Buka Blokir Siswa yang Terkena Auto-Block Keamanan.
     */
    public function unblockStudent(CbtExam $exam, CbtSession $session): JsonResponse|RedirectResponse
    {
        $this->requireProctorAccess();
        $session->update([
            'is_blocked' => false,
            'status' => 'in_progress',
            'unblocked_at' => now(),
            'unblocked_by' => Auth::id(),
        ]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Blokir siswa berhasil dibuka.',
            ]);
        }

        return back()->with('success', "Blokir ujian untuk siswa {$session->student?->name} berhasil dibuka.");
    }

    /**
     * Simpan Daftar Ruang Ujian Custom untuk Paket Ujian Ini.
     */
    public function storeRooms(Request $request, CbtExam $exam): RedirectResponse
    {
        $this->requireProctorAccess();
        $validated = $request->validate([
            'rooms' => 'required|string|max:1000',
        ]);

        $rooms = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $validated['rooms'])))));
        if (empty($rooms)) {
            $rooms = ['Ruang 01'];
        }

        $exam->update(['available_rooms' => $rooms]);

        return back()->with('cbt_active_tab', 'students')->with('success', 'Daftar ruang ujian berhasil diperbarui ('.count($rooms).' ruang).');
    }

    /**
     * Atur Siswa ke Ruang Ujian Secara Manual (Multi-Select per Ruang).
     */
    public function assignRoomStudents(Request $request, CbtExam $exam): RedirectResponse
    {
        $this->requireProctorAccess();
        $validated = $request->validate([
            'room_name' => 'required|string|max:50',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'sync_room' => 'nullable|boolean',
        ]);

        $roomName = trim($validated['room_name']);
        $studentIds = array_values(array_unique(array_map('intval', $validated['student_ids'])));

        if ($request->boolean('sync_room') && Schema::hasColumn('cbt_sessions', 'room_name')) {
            $exam->sessions()
                ->where('room_name', $roomName)
                ->whereNotIn('student_id', $studentIds)
                ->update(['room_name' => 'Belum Diatur']);
        }

        foreach ($studentIds as $idx => $studentId) {
            $session = $exam->sessions()->firstOrCreate(
                ['student_id' => $studentId],
                [
                    'status' => 'not_started',
                    'remaining_seconds' => $exam->duration_minutes * 60,
                    'is_allowed' => true,
                ]
            );
            $session->ensureCredentials();

            if (Schema::hasColumn('cbt_sessions', 'room_name')) {
                $session->update(['room_name' => $roomName]);
            }

            if (Schema::hasTable('cbt_rooms') && Schema::hasTable('cbt_room_students')) {
                $masterRoom = CbtRoom::firstOrCreate(
                    ['name' => $roomName],
                    [
                        'code' => strtoupper(Str::slug($roomName, '-')),
                        'capacity' => max(36, count($studentIds)),
                        'sort_order' => ((int) CbtRoom::max('sort_order')) + 1,
                        'is_active' => true,
                    ]
                );
                CbtRoomStudent::updateOrCreate(
                    ['student_id' => $studentId],
                    [
                        'cbt_room_id' => $masterRoom->id,
                        'seat_number' => sprintf('%02d', $idx + 1),
                        'assigned_by' => Auth::id(),
                    ]
                );
            }
        }

        $existingRooms = is_array($exam->available_rooms) ? $exam->available_rooms : [];
        if (! in_array($roomName, $existingRooms, true)) {
            $existingRooms[] = $roomName;
            $exam->update(['available_rooms' => array_values(array_unique($existingRooms))]);
        }

        return back()->with('cbt_active_tab', 'students')->with('success', 'Berhasil menempatkan '.count($studentIds)." siswa ke {$roomName}.");
    }

    /**
     * Distribusi Siswa ke Ruang Ujian (Otomatis Zig-Zag Rombel / Sequential).
     */
    public function distributeRooms(Request $request, CbtExam $exam, CbtDocumentService $docService): RedirectResponse
    {
        $this->requireProctorAccess();
        $request->validate([
            'rooms' => 'required|string',
            'capacity' => 'required|integer|min:1|max:100',
            'mode' => 'required|in:zigzag,sequential',
        ]);

        $roomNames = array_filter(array_map('trim', explode(',', $request->rooms)));
        if (empty($roomNames)) {
            $roomNames = ['Ruang 01'];
        }

        $count = $docService->distributeStudentsToRooms(
            $exam,
            $roomNames,
            (int) $request->capacity,
            $request->mode
        );

        return back()->with('cbt_active_tab', 'students')->with('success', "✨ Berhasil mendistribusikan {$count} siswa ke dalam ".count($roomNames).' ruang ujian.');
    }

    /**
     * Toggle Akses Masuk Siswa ke Ujian (Aktif / Nonaktif Perorangan).
     */
    public function toggleStudentAccess(Request $request, CbtExam $exam, CbtSession $session): JsonResponse|RedirectResponse
    {
        $this->requireProctorAccess();
        $session->update([
            'is_allowed' => ! $session->is_allowed,
        ]);

        $statusText = $session->is_allowed ? 'diaktifkan (diizinkan)' : 'dinonaktifkan (dikunci)';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_allowed' => $session->is_allowed,
                'message' => "Akses ujian untuk {$session->student?->name} berhasil {$statusText}.",
            ]);
        }

        return back()->with('success', "Akses ujian untuk siswa {$session->student?->name} berhasil {$statusText}.");
    }

    /**
     * Update Ruang Ujian Siswa.
     */
    public function updateStudentRoom(Request $request, CbtExam $exam, CbtSession $session): JsonResponse|RedirectResponse
    {
        $this->requireProctorAccess();
        $request->validate([
            'room_name' => 'required|string|max:50',
        ]);

        $session->update([
            'room_name' => trim($request->room_name),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'room_name' => $session->room_name,
                'message' => "Ruang ujian {$session->student?->name} diubah ke {$session->room_name}.",
            ]);
        }

        return back()->with('success', "Ruang ujian untuk {$session->student?->name} berhasil diubah ke {$session->room_name}.");
    }

    /**
     * Update Akses Masal Siswa (Allow All / Block All).
     */
    public function bulkUpdateAccess(Request $request, CbtExam $exam): RedirectResponse
    {
        $this->requireProctorAccess();
        $request->validate([
            'action' => 'required|in:allow_all,block_all',
            'room_name' => 'nullable|string',
        ]);

        $isAllowed = $request->action === 'allow_all';
        $query = $exam->sessions();

        if ($request->filled('room_name') && Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'room_name')) {
            $query->where('room_name', $request->room_name);
        }

        if (Schema::hasTable('cbt_sessions') && Schema::hasColumn('cbt_sessions', 'is_allowed')) {
            $query->update(['is_allowed' => $isAllowed]);
        }

        $statusText = $isAllowed ? 'diaktifkan' : 'dinonaktifkan';
        $roomInfo = $request->filled('room_name') ? " pada {$request->room_name}" : '';

        return back()->with('success', "Akses ujian siswa{$roomInfo} berhasil {$statusText}.");
    }

    /**
     * Rekap Hasil Nilai Ujian & Penilaian Manual Esai.
     */
    public function results(CbtExam $exam, CbtGradingService $grading): View
    {
        $exam->load(['questions', 'classes', 'subject']);
        $sessions = $exam->sessions()
            ->with(['student.schoolClass', 'answers.question'])
            ->orderByDesc('final_grade')
            ->get();

        // Pastikan kalkulasi nilai sudah ter-update
        foreach ($sessions as $s) {
            if ($s->status === 'submitted' && ! $s->is_graded) {
                $grading->recalculateSession($s);
            }
        }

        $avgGrade = $sessions->where('status', 'submitted')->avg('final_grade') ?? 0;
        $highest = $sessions->where('status', 'submitted')->max('final_grade') ?? 0;
        $lowest = $sessions->where('status', 'submitted')->min('final_grade') ?? 0;
        $passCount = $sessions->filter(fn ($s) => $s->isPassed())->count();

        return view('cbt.exams.results', compact('exam', 'sessions', 'avgGrade', 'highest', 'lowest', 'passCount'));
    }

    /**
     * Ekspor Rekap Hasil Nilai Ujian CBT ke Format Excel (.xlsx).
     */
    public function exportResultsExcel(
        Request $request,
        CbtExam $exam,
        CbtGradingService $grading,
        CbtScoreExcelService $excel
    ): Response {
        $this->requireProctorAccess();
        $exam->load(['questions', 'classes', 'subject', 'teacher.user']);

        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $roomName = $request->filled('room') ? trim((string) $request->room) : null;
        $filterClass = $classId ? SchoolClass::find($classId) : null;

        $sessionsQuery = $exam->sessions()
            ->with(['student.schoolClass', 'answers.question'])
            ->orderByDesc('final_grade');

        if ($classId) {
            $sessionsQuery->whereHas('student', function ($q) use ($classId): void {
                $q->where('class_id', $classId);
            });
        }
        if ($roomName !== null && $roomName !== '' && Schema::hasColumn('cbt_sessions', 'room_name')) {
            $sessionsQuery->where('room_name', $roomName);
        }

        $sessions = $sessionsQuery->get();
        foreach ($sessions as $s) {
            if ($s->status === 'submitted' && ! $s->is_graded) {
                $grading->recalculateSession($s);
            }
        }

        $binary = $excel->generateExamResultsXlsx($exam, $sessions, $filterClass, $roomName);
        $safeCode = Str::slug(($exam->subject?->name ?? 'Mapel').'-'.$exam->exam_code.($filterClass ? '-'.$filterClass->name : ''), '_');
        $filename = 'Nilai_CBT_'.$safeCode.'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Cetak Rekap Hasil Nilai Ujian Resmi (Format Siap Simpan / Cetak PDF).
     */
    public function printResults(
        Request $request,
        CbtExam $exam,
        CbtGradingService $grading,
        CbtDocumentService $docService
    ): View {
        $this->requireProctorAccess();
        $exam->load(['questions', 'classes', 'subject', 'teacher.user']);

        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $roomName = $request->filled('room') ? trim((string) $request->room) : null;
        $selectedClass = $classId ? SchoolClass::find($classId) : null;
        $availableRooms = $docService->getAvailableRooms($exam);

        $sessionsQuery = $exam->sessions()
            ->with(['student.schoolClass', 'answers.question'])
            ->orderByDesc('final_grade');

        if ($classId) {
            $sessionsQuery->whereHas('student', function ($q) use ($classId): void {
                $q->where('class_id', $classId);
            });
        }
        if ($roomName !== null && $roomName !== '' && Schema::hasColumn('cbt_sessions', 'room_name')) {
            $sessionsQuery->where('room_name', $roomName);
        }

        $sessions = $sessionsQuery->get();
        foreach ($sessions as $s) {
            if ($s->status === 'submitted' && ! $s->is_graded) {
                $grading->recalculateSession($s);
            }
        }

        $submittedSessions = $sessions->where('status', 'submitted');
        $submittedCount = $submittedSessions->count();
        $avgGrade = $submittedCount > 0 ? round((float) $submittedSessions->avg('final_grade'), 2) : 0.0;
        $highest = $submittedCount > 0 ? round((float) $submittedSessions->max('final_grade'), 2) : 0.0;
        $lowest = $submittedCount > 0 ? round((float) $submittedSessions->min('final_grade'), 2) : 0.0;
        $passCount = $submittedSessions->filter(fn ($s) => $s->isPassed())->count();

        $classBreakdown = $sessions
            ->groupBy(fn ($s) => $s->student?->schoolClass?->name ?? 'Tanpa Kelas')
            ->map(function ($group, $clsName) use ($exam): array {
                $sub = $group->where('status', 'submitted');
                $subCount = $sub->count();
                $kkm = (float) ($exam->pass_percentage ?? 75.0);
                $pass = $sub->filter(fn ($s) => (float) $s->final_grade >= $kkm)->count();

                return [
                    'class_name' => $clsName,
                    'total' => $group->count(),
                    'submitted' => $subCount,
                    'avg' => $subCount > 0 ? round((float) $sub->avg('final_grade'), 1) : 0.0,
                    'highest' => $subCount > 0 ? round((float) $sub->max('final_grade'), 1) : 0.0,
                    'lowest' => $subCount > 0 ? round((float) $sub->min('final_grade'), 1) : 0.0,
                    'pass' => $pass,
                    'remedial' => max(0, $subCount - $pass),
                ];
            })
            ->sortKeys()
            ->values()
            ->all();

        return view('cbt.documents.rekap_nilai', [
            'school' => $docService->getSchoolMetadata(),
            'exam' => $exam,
            'sessions' => $sessions,
            'selectedClass' => $selectedClass,
            'selectedRoom' => $roomName,
            'availableRooms' => $availableRooms,
            'avgGrade' => $avgGrade,
            'highest' => $highest,
            'lowest' => $lowest,
            'passCount' => $passCount,
            'submittedCount' => $submittedCount,
            'classBreakdown' => $classBreakdown,
        ]);
    }

    /**
     * Simpan Nilai Koreksi Manual Esai oleh Guru.
     */
    /**
     * Analisa & Nilai Otomatis Jawaban Isian Singkat & Esai Menggunakan AI dengan Rentang 1-10 atau 1-100.
     */
    public function aiGradeExam(Request $request, CbtExam $exam, CbtGradingService $grading): RedirectResponse
    {
        $this->requireProctorAccess();

        $validated = $request->validate([
            'ai_score_scale' => 'nullable|in:1_10,1_100',
            'session_id' => 'nullable|integer|exists:cbt_sessions,id',
            'force_regrade' => 'nullable|boolean',
        ]);

        if (! empty($validated['ai_score_scale']) && $exam->ai_score_scale !== $validated['ai_score_scale']) {
            $exam->update(['ai_score_scale' => $validated['ai_score_scale']]);
            $exam->refresh();
        }

        $query = $exam->sessions()->where('status', 'submitted');
        if (! empty($validated['session_id'])) {
            $query->where('id', (int) $validated['session_id']);
        }

        $sessions = $query->get();
        $totalGradedAnswers = 0;

        foreach ($sessions as $session) {
            $totalGradedAnswers += $grading->gradeSessionSubjectiveWithAi(
                $session,
                allowRemoteApi: true,
                forceRegrade: $request->boolean('force_regrade', true)
            );
            $grading->recalculateSession($session);
        }

        $bounds = $exam->getAiScoreScaleBounds();

        return back()->with(
            'success',
            "🤖 AI selesai menganalisa & menilai {$totalGradedAnswers} jawaban esai/isian singkat (Skala {$bounds['label']}, jawaban salah total tetap bernilai {$bounds['min']})."
        );
    }

    public function gradeEssay(Request $request, CbtExam $exam, CbtSession $session, CbtGradingService $grading): RedirectResponse
    {
        $scores = $request->input('essay_scores', []);
        $scaleScores = $request->input('ai_scale_scores', []);
        $feedbacks = $request->input('essay_feedbacks', []);
        $bounds = $exam->getAiScoreScaleBounds();

        foreach ($scores as $ansId => $score) {
            $answer = $session->answers()->find($ansId);
            if ($answer) {
                $maxWeight = (float) ($answer->question?->score_weight ?? 1);
                if (isset($scaleScores[$ansId]) && $scaleScores[$ansId] !== '') {
                    $scaleVal = max((float) $bounds['min'], min((float) $bounds['max'], (float) $scaleScores[$ansId]));
                    $finalScore = round(($scaleVal / $bounds['max']) * $maxWeight, 2);
                    $aiRaw = $scaleVal;
                } else {
                    $finalScore = min($maxWeight, max(0.0, (float) $score));
                    $aiRaw = $maxWeight > 0
                        ? max($bounds['min'], min($bounds['max'], round(($finalScore / $maxWeight) * $bounds['max'], 1)))
                        : $bounds['min'];
                }

                $answer->update([
                    'score_earned' => $finalScore,
                    'ai_raw_score' => $aiRaw,
                    'ai_score_min' => $bounds['min'],
                    'ai_score_max' => $bounds['max'],
                    'is_correct' => $finalScore >= ($maxWeight * 0.5),
                    'teacher_feedback' => $feedbacks[$ansId] ?? null,
                    'graded_by_ai' => false,
                ]);
            }
        }

        $grading->recalculateSession($session);

        return back()->with('success', "Koreksi nilai esai untuk {$session->student?->name} berhasil disimpan.");
    }

    // =========================================================================
    // DOKUMEN KURIKULUM & ADMINISTRASI UJIAN (CETAK RESMI)
    // =========================================================================

    public function printKisiKisi(CbtExam $exam, CbtDocumentService $docService): View
    {
        $data = $docService->prepareKisiKisiData($exam);

        return view('cbt.documents.kisi_kisi', $data);
    }

    public function printKartuSoal(CbtExam $exam, CbtDocumentService $docService): View
    {
        $data = $docService->prepareKartuSoalData($exam);

        return view('cbt.documents.kartu_soal', $data);
    }

    public function printKartuPeserta(Request $request, CbtExam $exam, CbtDocumentService $docService): View
    {
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $roomName = $request->filled('room') ? trim($request->room) : null;
        $data = $docService->prepareKartuPesertaData($exam, $classId, $roomName);

        return view('cbt.documents.kartu_peserta', $data);
    }

    public function printDaftarHadir(Request $request, CbtExam $exam, CbtDocumentService $docService): View
    {
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $roomName = $request->filled('room') ? trim((string) $request->room) : null;
        $isManual = $request->boolean('is_manual');
        $proctorId = $request->filled('proctor_id') ? (int) $request->query('proctor_id') : null;
        $proctorName = $request->filled('proctor_name') ? trim((string) $request->query('proctor_name')) : null;
        $data = $docService->prepareDaftarHadirData($exam, $classId, $roomName, $isManual, $proctorId, $proctorName);

        return view('cbt.documents.daftar_hadir', $data);
    }

    public function printBeritaAcara(Request $request, CbtExam $exam, CbtDocumentService $docService): View
    {
        $classId = $request->filled('class_id') ? (int) $request->class_id : null;
        $roomName = $request->filled('room') ? trim((string) $request->room) : null;
        $isManual = $request->boolean('is_manual');
        $proctorId = $request->filled('proctor_id') ? (int) $request->query('proctor_id') : null;
        $proctorName = $request->filled('proctor_name') ? trim((string) $request->query('proctor_name')) : null;
        $data = $docService->prepareBeritaAcaraData($exam, $classId, $roomName, $isManual, $proctorId, $proctorName);

        return view('cbt.documents.berita_acara', $data);
    }
}
