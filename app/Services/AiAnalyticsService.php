<?php

namespace App\Services;

use App\Models\AcademicSupervision;
use App\Models\Achievement;
use App\Models\AiReport;
use App\Models\AiSetting;
use App\Models\Archive;
use App\Models\Asset;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenance;
use App\Models\Attendance;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\CashTransaction;
use App\Models\CbtExam;
use App\Models\Complaint;
use App\Models\Disposition;
use App\Models\EarlyLeaveRequest;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\Good;
use App\Models\GoodsBorrowing;
use App\Models\Guest;
use App\Models\GuidanceRecord;
use App\Models\IncomingLetter;
use App\Models\LibraryBook;
use App\Models\LibraryLoan;
use App\Models\LibraryVisitor;
use App\Models\MeetingNote;
use App\Models\OutgoingLetter;
use App\Models\QuranTadarusLog;
use App\Models\QuranTahfidzRecord;
use App\Models\Room;
use App\Models\SchoolExitPermit;
use App\Models\SchoolIdentity;
use App\Models\Sppd;
use App\Models\StockOpname;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentMutation;
use App\Models\StudentScholarship;
use App\Models\StudentViolation;
use App\Models\Subject;
use App\Models\TaxRecord;
use App\Models\Teacher;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AiAnalyticsService
{
    /** @var array<string, string> */
    private const RETIRED_GEMINI_ALIASES = [
        'gemini-1.5-flash' => 'gemini-flash-lite-latest',
        'gemini-1.5-pro' => 'gemini-3.5-flash',
        'gemini-2.0-flash-exp' => 'gemini-flash-lite-latest',
        'gemini-2.5-flash' => 'gemini-flash-lite-latest',
    ];

    /** @var array<int, string> */
    public const SUPPORTED_MODULES = [
        'executive_headmaster',
        'kesiswaan',
        'kepegawaian',
        'keuangan',
        'persuratan',
        'sarpras',
        'gudang',
        'arsip',
        'tamu',
        'akademik_layanan',
    ];

    /**
     * Jalankan analisis eksekutif AI berbasis data faktual real-time.
     *
     * @return array<string, mixed>
     */
    public static function analyze(
        string $module,
        string $period = 'Periode Berjalan',
        ?string $focusPrompt = null
    ): array {
        if (function_exists('set_time_limit')) {
            @set_time_limit(60);
        }

        $startedAt = microtime(true);
        $setting = AiSetting::current();

        // 1. Kumpulkan data ground-truth faktual dari database (anti-crash dengan Schema guard)
        $groundTruth = self::gatherGroundTruthData($module);
        [$healthScore, $healthLabel] = self::calculateOperationalHealthScore($module, $groundTruth);
        $groundTruth['operational_health_score'] = $healthScore;
        $groundTruth['operational_health_status'] = $healthLabel;

        // 2. Bangun baseline analisis lokal deterministik sebagai cadangan / pelengkap field kosong
        $localBaseline = self::generateLocalAnalyticalReport($module, $period, $groundTruth, $focusPrompt);

        // 3. Jika AI eksternal aktif & tersedia API key/endpoint, jalankan dengan batas waktu terukur
        $analysis = $localBaseline;
        $engineUsed = 'SIS-SMA1LE Grounded Heuristic Engine (Lokal Cepat)';

        $effectiveKey = $setting->getEffectiveApiKey();
        $canCallExternal = $setting->is_active && (
            ($setting->provider === 'gemini' && ! empty($effectiveKey))
            || ($setting->provider === 'openai' && ! empty($effectiveKey))
            || ($setting->provider === 'custom' && ! empty($setting->api_endpoint))
        );

        if ($canCallExternal) {
            try {
                $externalResult = self::callExternalAi($setting, $module, $period, $groundTruth, $focusPrompt);
                if ($externalResult) {
                    $engineUsed = (string) ($externalResult['_engine'] ?? ('External AI ('.$setting->provider.')'));
                    unset($externalResult['_engine']);
                    $analysis = self::mergeWithBaseline($externalResult, $localBaseline);
                }
            } catch (\Throwable $e) {
                Log::warning('External AI executive analysis failed, using local grounded engine: '.$e->getMessage());
            }
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        return self::saveReport(
            $module,
            $period,
            $analysis,
            $groundTruth,
            $engineUsed,
            $latencyMs,
            $healthScore,
            $focusPrompt
        );
    }

    /**
     * Mengumpulkan agregat data database aktual sesuai modul dengan guard tabel.
     *
     * @return array<string, mixed>
     */
    public static function gatherGroundTruthData(string $module): array
    {
        $data = [];
        $isExecutive = $module === 'executive_headmaster';

        if ($isExecutive || $module === 'kesiswaan') {
            $data = array_merge($data, self::gatherKesiswaanMetrics());
        }

        if ($isExecutive || $module === 'kepegawaian') {
            $data = array_merge($data, self::gatherKepegawaianMetrics());
        }

        if ($isExecutive || $module === 'keuangan') {
            $data = array_merge($data, self::gatherKeuanganMetrics());
        }

        if ($isExecutive || $module === 'persuratan') {
            $data = array_merge($data, self::gatherPersuratanMetrics());
        }

        if ($isExecutive || $module === 'sarpras') {
            $data = array_merge($data, self::gatherSarprasMetrics());
        }

        if ($isExecutive || $module === 'gudang') {
            $data = array_merge($data, self::gatherGudangMetrics());
        }

        if ($isExecutive || $module === 'arsip') {
            $data = array_merge($data, self::gatherArsipMetrics());
        }

        if ($isExecutive || $module === 'tamu') {
            $data = array_merge($data, self::gatherTamuPengaduanMetrics());
        }

        if ($isExecutive || $module === 'akademik_layanan') {
            $data = array_merge($data, self::gatherAkademikLayananMetrics());
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherKesiswaanMetrics(): array
    {
        $metrics = [
            'total_students' => 0,
            'active_students' => 0,
            'students_male' => 0,
            'students_female' => 0,
            'today_attendances_count' => 0,
            'today_present_count' => 0,
            'today_attendance_rate_pct' => 0.0,
            'achievements_count' => 0,
            'verified_achievements_count' => 0,
            'violations_count' => 0,
            'violation_points_sum' => 0,
            'guidance_records_count' => 0,
            'scholarships_count' => 0,
            'scholarships_amount' => 0.0,
            'student_mutations_count' => 0,
            'exit_permits_today' => 0,
            'early_leaves_today' => 0,
        ];

        if (Schema::hasTable('students')) {
            $metrics['total_students'] = Student::count();
            $metrics['active_students'] = Student::active()->count();
            $metrics['students_male'] = Student::active()->where('gender', 'L')->count();
            $metrics['students_female'] = Student::active()->where('gender', 'P')->count();
        }

        if (Schema::hasTable('attendances')) {
            $today = Carbon::now('Asia/Jakarta')->toDateString();
            $metrics['today_attendances_count'] = Attendance::whereDate('date', $today)->count();
            $metrics['today_present_count'] = Attendance::whereDate('date', $today)
                ->whereIn('status', ['HADIR', 'TERLAMBAT'])
                ->count();
            $metrics['today_attendance_rate_pct'] = $metrics['active_students'] > 0
                ? round(($metrics['today_present_count'] / $metrics['active_students']) * 100, 1)
                : 0.0;
        }

        // Gunakan tabel kanonis achievements/violations, fallback ke legacy hanya jika eksis
        if (Schema::hasTable('achievements')) {
            $metrics['achievements_count'] = Achievement::count();
            $metrics['verified_achievements_count'] = Achievement::where('status', 'DIVERIFIKASI')->count();
        } elseif (Schema::hasTable('student_achievements')) {
            $metrics['achievements_count'] = StudentAchievement::count();
            $metrics['verified_achievements_count'] = $metrics['achievements_count'];
        }

        if (Schema::hasTable('violations')) {
            $metrics['violations_count'] = Violation::count();
            $metrics['violation_points_sum'] = (int) Violation::sum('points');
        } elseif (Schema::hasTable('student_violations')) {
            $metrics['violations_count'] = StudentViolation::count();
            $metrics['violation_points_sum'] = (int) StudentViolation::sum('points');
        }

        if (Schema::hasTable('guidance_records')) {
            $metrics['guidance_records_count'] = GuidanceRecord::count();
        }

        if (Schema::hasTable('student_scholarships')) {
            $metrics['scholarships_count'] = StudentScholarship::count();
            $metrics['scholarships_amount'] = (float) StudentScholarship::sum('amount');
        }

        if (Schema::hasTable('student_mutations')) {
            $metrics['student_mutations_count'] = StudentMutation::count();
        }

        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();
        if (Schema::hasTable('school_exit_permits')) {
            $metrics['exit_permits_today'] = SchoolExitPermit::whereDate('created_at', $todayDate)->count();
        }

        if (Schema::hasTable('early_leave_requests')) {
            $metrics['early_leaves_today'] = EarlyLeaveRequest::whereDate('created_at', $todayDate)->count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherKepegawaianMetrics(): array
    {
        $metrics = [
            'total_employees' => 0,
            'total_teachers' => 0,
            'total_staff' => 0,
            'certified_teachers' => 0,
            'certified_teacher_pct' => 0.0,
            'pns_count' => 0,
            'pppk_count' => 0,
            'honorer_count' => 0,
            'kp_due_count' => 0,
            'kgb_due_count' => 0,
            'pppk_expiring_count' => 0,
            'pending_leaves_count' => 0,
            'master_teachers_count' => 0,
        ];

        if (Schema::hasTable('employees')) {
            $activeQuery = Employee::active();
            $metrics['total_employees'] = (clone $activeQuery)->count();
            $metrics['total_teachers'] = (clone $activeQuery)->teachers()->count();
            $metrics['total_staff'] = (clone $activeQuery)->staff()->count();
            $metrics['certified_teachers'] = (clone $activeQuery)->teachers()->where('is_certified', true)->count();
            $metrics['certified_teacher_pct'] = $metrics['total_teachers'] > 0
                ? round(($metrics['certified_teachers'] / $metrics['total_teachers']) * 100, 1)
                : 0.0;
            $metrics['pns_count'] = (clone $activeQuery)->where('employment_status', 'PNS')->count();
            $metrics['pppk_count'] = (clone $activeQuery)->where('employment_status', 'PPPK')->count();
            $metrics['honorer_count'] = (clone $activeQuery)->whereIn('employment_status', ['GTT', 'PTT', 'Honorer', 'HONORER'])->count();

            $kpThreshold = now()->addMonths(6)->toDateString();
            $kgbThreshold = now()->addMonths(3)->toDateString();
            $metrics['kp_due_count'] = (clone $activeQuery)->whereNotNull('next_kp_tmt')->whereDate('next_kp_tmt', '<=', $kpThreshold)->count();
            $metrics['kgb_due_count'] = (clone $activeQuery)->whereNotNull('next_kgb_tmt')->whereDate('next_kgb_tmt', '<=', $kgbThreshold)->count();
            $metrics['pppk_expiring_count'] = (clone $activeQuery)->whereNotNull('pppk_contract_end')->whereDate('pppk_contract_end', '<=', $kpThreshold)->count();
        }

        if (Schema::hasTable('employee_leaves')) {
            $metrics['pending_leaves_count'] = EmployeeLeave::where('status', 'Menunggu')->count();
        }

        if (Schema::hasTable('teachers')) {
            $metrics['master_teachers_count'] = Teacher::where('is_active', true)->count() ?: Teacher::count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherKeuanganMetrics(): array
    {
        $metrics = [
            'budgets_count' => 0,
            'total_budget_allocated' => 0.0,
            'total_budget_realized' => 0.0,
            'total_income' => 0.0,
            'total_expense' => 0.0,
            'cash_balance' => 0.0,
            'budget_absorption_pct' => 0.0,
            'unverified_tx_count' => 0,
            'tax_records_count' => 0,
            'tax_total_amount' => 0.0,
            'pending_tax_count' => 0,
        ];

        if (Schema::hasTable('budgets')) {
            $metrics['budgets_count'] = Budget::count();
        }

        if (Schema::hasTable('budget_items')) {
            $metrics['total_budget_allocated'] = (float) BudgetItem::sum('allocated_amount');
            $metrics['total_budget_realized'] = (float) BudgetItem::sum('realized_amount');
        }

        if (Schema::hasTable('cash_transactions')) {
            $metrics['total_income'] = (float) CashTransaction::sum('debit');
            $metrics['total_expense'] = (float) CashTransaction::sum('credit');
            $metrics['cash_balance'] = $metrics['total_income'] - $metrics['total_expense'];
            $metrics['unverified_tx_count'] = CashTransaction::where('is_verified', false)->count();
        }

        $metrics['budget_absorption_pct'] = $metrics['total_budget_allocated'] > 0
            ? round(($metrics['total_budget_realized'] / $metrics['total_budget_allocated']) * 100, 2)
            : 0.0;

        if (Schema::hasTable('tax_records')) {
            $metrics['tax_records_count'] = TaxRecord::count();
            $metrics['tax_total_amount'] = (float) TaxRecord::sum('tax_amount');
            $metrics['pending_tax_count'] = TaxRecord::where('status', '!=', 'Disetor')->count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherPersuratanMetrics(): array
    {
        $metrics = [
            'incoming_letters_count' => 0,
            'outgoing_letters_count' => 0,
            'pending_dispositions_count' => 0,
            'completed_dispositions_count' => 0,
            'overdue_dispositions_count' => 0,
            'sppd_count' => 0,
            'meeting_notes_count' => 0,
        ];

        if (Schema::hasTable('incoming_letters')) {
            $metrics['incoming_letters_count'] = IncomingLetter::count();
        }

        if (Schema::hasTable('outgoing_letters')) {
            $metrics['outgoing_letters_count'] = OutgoingLetter::count();
        }

        if (Schema::hasTable('dispositions')) {
            $metrics['pending_dispositions_count'] = Disposition::where('status', '!=', 'Selesai')->count();
            $metrics['completed_dispositions_count'] = Disposition::where('status', 'Selesai')->count();
            $metrics['overdue_dispositions_count'] = Disposition::where('status', '!=', 'Selesai')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->count();
        }

        if (Schema::hasTable('sppds')) {
            $metrics['sppd_count'] = Sppd::count();
        }

        if (Schema::hasTable('meeting_notes')) {
            $metrics['meeting_notes_count'] = MeetingNote::count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherSarprasMetrics(): array
    {
        $metrics = [
            'total_assets_count' => 0,
            'total_assets_value' => 0.0,
            'assets_good_condition' => 0,
            'assets_minor_damage' => 0,
            'assets_heavy_damage' => 0,
            'assets_good_pct' => 0.0,
            'pending_maintenance_count' => 0,
            'asset_disposals_count' => 0,
            'kib_b_count' => 0,
            'kib_e_count' => 0,
            'total_rooms_count' => 0,
            'rooms_with_kir' => 0,
        ];

        if (Schema::hasTable('assets')) {
            $metrics['total_assets_count'] = Asset::count();
            $metrics['total_assets_value'] = (float) Asset::sum('price');
            $metrics['assets_good_condition'] = Asset::where('condition', 'Baik')->count();
            $metrics['assets_minor_damage'] = Asset::where('condition', 'Rusak Ringan')->count();
            $metrics['assets_heavy_damage'] = Asset::where('condition', 'Rusak Berat')->count();
            $metrics['assets_good_pct'] = $metrics['total_assets_count'] > 0
                ? round(($metrics['assets_good_condition'] / $metrics['total_assets_count']) * 100, 1)
                : 0.0;
            $metrics['kib_b_count'] = Asset::where('kib_type', 'B')->count();
            $metrics['kib_e_count'] = Asset::where('kib_type', 'E')->count();
        }

        if (Schema::hasTable('asset_maintenances')) {
            $metrics['pending_maintenance_count'] = AssetMaintenance::where('status', '!=', 'Selesai')->count();
        }

        if (Schema::hasTable('asset_disposals')) {
            $metrics['asset_disposals_count'] = AssetDisposal::count();
        }

        if (Schema::hasTable('rooms')) {
            $metrics['total_rooms_count'] = Room::count();
            $metrics['rooms_with_kir'] = Schema::hasTable('assets') ? Room::whereHas('assets')->count() : 0;
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherGudangMetrics(): array
    {
        $metrics = [
            'total_goods_count' => 0,
            'bhp_goods_count' => 0,
            'low_stock_goods_count' => 0,
            'low_stock_items_sample' => '-',
            'active_borrowings_count' => 0,
            'overdue_borrowings_count' => 0,
            'stock_opnames_count' => 0,
        ];

        if (Schema::hasTable('goods')) {
            $metrics['total_goods_count'] = Good::count();
            $metrics['bhp_goods_count'] = Good::where('item_type', 'BHP')->count();
            $lowStockQuery = Good::whereColumn('current_stock', '<=', 'minimum_stock');
            $metrics['low_stock_goods_count'] = (clone $lowStockQuery)->count();
            $lowNames = (clone $lowStockQuery)->orderBy('current_stock')->limit(5)->pluck('name')->all();
            $metrics['low_stock_items_sample'] = ! empty($lowNames) ? implode(', ', $lowNames) : 'Semua stok aman';
        }

        if (Schema::hasTable('goods_borrowings')) {
            $metrics['active_borrowings_count'] = GoodsBorrowing::where('status', 'Dipinjam')->count();
            $metrics['overdue_borrowings_count'] = GoodsBorrowing::where('status', 'Dipinjam')
                ->whereNotNull('expected_return_date')
                ->whereDate('expected_return_date', '<', now()->toDateString())
                ->count();
        }

        if (Schema::hasTable('stock_opnames')) {
            $metrics['stock_opnames_count'] = StockOpname::count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherArsipMetrics(): array
    {
        $metrics = [
            'total_archives_count' => 0,
            'active_archives_count' => 0,
            'inactive_archives_count' => 0,
            'expiring_archives_count' => 0,
            'archives_with_file_count' => 0,
        ];

        if (Schema::hasTable('archives')) {
            $metrics['total_archives_count'] = Archive::count();
            $metrics['active_archives_count'] = Archive::where('archive_status', 'Aktif')->count();
            $metrics['inactive_archives_count'] = Archive::where('archive_status', 'Inaktif')->count();
            $metrics['expiring_archives_count'] = Archive::whereNotNull('retention_expire_date')
                ->whereDate('retention_expire_date', '<=', now()->addMonths(6)->toDateString())
                ->count();
            $metrics['archives_with_file_count'] = Archive::whereNotNull('file_path')->count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherTamuPengaduanMetrics(): array
    {
        $metrics = [
            'total_guests_count' => 0,
            'guests_today' => 0,
            'guests_active' => 0,
            'complaints_total_count' => 0,
            'complaints_pending_count' => 0,
            'complaints_resolved_count' => 0,
            'library_visitors_today' => 0,
        ];

        if (Schema::hasTable('guests')) {
            $metrics['total_guests_count'] = Guest::count();
            $metrics['guests_today'] = Guest::today()->count();
            $metrics['guests_active'] = Guest::checkedIn()->count();
        }

        if (Schema::hasTable('complaints')) {
            $metrics['complaints_total_count'] = Complaint::count();
            $metrics['complaints_pending_count'] = Complaint::whereIn('status', ['MENUNGGU', 'DIPROSES'])->count();
            $metrics['complaints_resolved_count'] = Complaint::where('status', 'SELESAI')->count();
        }

        if (Schema::hasTable('library_visitors')) {
            $metrics['library_visitors_today'] = LibraryVisitor::whereDate('visited_at', Carbon::now('Asia/Jakarta')->toDateString())->count();
        }

        return $metrics;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function gatherAkademikLayananMetrics(): array
    {
        $metrics = [
            'subjects_count' => Schema::hasTable('subjects') ? Subject::count() : 0,
            'cbt_exams_count' => Schema::hasTable('cbt_exams') ? CbtExam::count() : 0,
            'supervisions_count' => Schema::hasTable('academic_supervisions') ? AcademicSupervision::count() : 0,
            'library_books_count' => Schema::hasTable('library_books') ? LibraryBook::count() : 0,
            'library_active_loans_count' => Schema::hasTable('library_loans') ? LibraryLoan::where('status', 'Dipinjam')->count() : 0,
            'tadarus_valid_ayahs' => Schema::hasTable('quran_tadarus_logs')
                ? (int) QuranTadarusLog::whereIn('verification_status', QuranTadarusLog::countedStatuses())->sum('total_ayahs')
                : 0,
            'tahfidz_records_count' => Schema::hasTable('quran_tahfidz_records') ? QuranTahfidzRecord::count() : 0,
        ];

        return $metrics;
    }

    /**
     * Hitung skor kesehatan tata kelola deterministik (0-100) dari metrik aktual.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: string}
     */
    public static function calculateOperationalHealthScore(string $module, array $data): array
    {
        $penalties = 0;

        if (($data['pending_dispositions_count'] ?? 0) > 0) {
            $penalties += min(15, ($data['pending_dispositions_count'] ?? 0) * 3);
        }
        if (($data['overdue_dispositions_count'] ?? 0) > 0) {
            $penalties += min(15, ($data['overdue_dispositions_count'] ?? 0) * 5);
        }
        if (($data['low_stock_goods_count'] ?? 0) > 0) {
            $penalties += min(12, ($data['low_stock_goods_count'] ?? 0) * 3);
        }
        if (($data['assets_heavy_damage'] ?? 0) > 0) {
            $penalties += min(12, ($data['assets_heavy_damage'] ?? 0) * 2);
        }
        if (($data['pending_tax_count'] ?? 0) > 0) {
            $penalties += min(15, ($data['pending_tax_count'] ?? 0) * 5);
        }
        if (($data['complaints_pending_count'] ?? 0) > 0) {
            $penalties += min(12, ($data['complaints_pending_count'] ?? 0) * 4);
        }
        if (($data['kp_due_count'] ?? 0) > 0 || ($data['kgb_due_count'] ?? 0) > 0) {
            $penalties += min(10, (($data['kp_due_count'] ?? 0) + ($data['kgb_due_count'] ?? 0)) * 2);
        }
        if ($module === 'keuangan' && ($data['cash_balance'] ?? 0) < 0) {
            $penalties += 25;
        }

        $score = max(45, min(99, 96 - $penalties));
        $label = match (true) {
            $score >= 88 => 'Sangat Prima',
            $score >= 75 => 'Baik & Terkendali',
            $score >= 60 => 'Perlu Atensi Manajerial',
            default => 'Prioritas Penanganan Segera',
        };

        return [$score, $label];
    }

    /**
     * Mesin analitik lokal deterministik untuk seluruh 10 domain eksekutif.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    protected static function generateLocalAnalyticalReport(
        string $module,
        string $period,
        array $data,
        ?string $focusPrompt = null
    ): array {
        $school = SchoolIdentity::current();
        $schoolName = $school->name ?: 'SMAN 1 Lengkong';
        $score = (int) ($data['operational_health_score'] ?? 90);
        $healthLabel = (string) ($data['operational_health_status'] ?? 'Baik');

        $findings = [];
        $issues = [];
        $recommendations = [];
        $actionPlans = [];
        $summary = '';
        $conclusions = '';

        if ($module === 'executive_headmaster') {
            $activeStudents = (int) ($data['active_students'] ?? 0);
            $totalTeachers = (int) ($data['total_teachers'] ?? 0);
            $ratio = $totalTeachers > 0 ? round($activeStudents / $totalTeachers, 1) : 0;
            $absorption = (float) ($data['budget_absorption_pct'] ?? 0);
            $pendingDisp = (int) ($data['pending_dispositions_count'] ?? 0);
            $lowStock = (int) ($data['low_stock_goods_count'] ?? 0);
            $heavyDamage = (int) ($data['assets_heavy_damage'] ?? 0);
            $pendingComplaints = (int) ($data['complaints_pending_count'] ?? 0);

            $summary = "Laporan Eksekutif Terpadu {$schoolName} periode {$period} (Indeks Kesiapan Operasional: {$score}/100 - {$healthLabel}). Tercatat {$activeStudents} siswa aktif diampu {$totalTeachers} pendidik (rasio {$ratio}:1) beserta ".($data['total_staff'] ?? 0).' tenaga kependidikan. Serapan anggaran BOSP mencapai '.$absorption.'% dengan saldo kas berjalan Rp '.number_format((float) ($data['cash_balance'] ?? 0), 0, ',', '.').'. Pada ketatausahaan tercatat '.$pendingDisp.' disposisi menunggu tindak lanjut, '.$lowStock.' jenis persediaan gudang di bawah batas minimum, serta '.$pendingComplaints.' tiket pengaduan publik aktif.';

            $findings[] = "Kesiswaan & Kedisiplinan: {$activeStudents} siswa aktif ({$data['students_male']} L / {$data['students_female']} P), {$data['verified_achievements_count']} prestasi terverifikasi dari {$data['achievements_count']} usulan, dan {$data['violations_count']} catatan kedisiplinan ({$data['violation_points_sum']} poin).";
            $findings[] = "Kepegawaian PTK: {$data['total_employees']} pegawai aktif ({$data['pns_count']} PNS, {$data['pppk_count']} PPPK, {$data['honorer_count']} Honorer), sertifikasi pendidik {$data['certified_teacher_pct']}%.";
            $findings[] = 'Keuangan & BOSP: Pagu alokasi Rp '.number_format((float) ($data['total_budget_allocated'] ?? 0), 0, ',', '.').' dengan realisasi Rp '.number_format((float) ($data['total_budget_realized'] ?? 0), 0, ',', '.')." ({$absorption}%).";
            $findings[] = 'Sarpras & Literasi: '.($data['total_assets_count'] ?? 0).' aset bernilai Rp '.number_format((float) ($data['total_assets_value'] ?? 0), 0, ',', '.').' ('.($data['assets_good_pct'] ?? 0)."% kondisi baik), ditambah {$data['supervisions_count']} supervisi 6 bidang & {$data['tadarus_valid_ayahs']} ayat tadarus terverifikasi.";

            if ($pendingDisp > 0) {
                $issues[] = "Terdapat {$pendingDisp} lembar disposisi surat masuk (termasuk {$data['overdue_dispositions_count']} melewati tenggat) yang belum tuntas.";
            }
            if ($lowStock > 0) {
                $issues[] = "Sebanyak {$lowStock} item BHP/gudang berada pada stok kritis ({$data['low_stock_items_sample']}).";
            }
            if ($heavyDamage > 0) {
                $issues[] = "Terdapat {$heavyDamage} unit aset berstatus Rusak Berat menunggu berita acara pemeliharaan/penghapusan.";
            }
            if (($data['kp_due_count'] ?? 0) > 0 || ($data['kgb_due_count'] ?? 0) > 0) {
                $issues[] = "Layanan kepegawaian: {$data['kp_due_count']} PTK mendekati jadwal Kenaikan Pangkat dan {$data['kgb_due_count']} PTK mendekati KGB.";
            }
            if ($pendingComplaints > 0) {
                $issues[] = "Kanal Pengaduan Publik memiliki {$pendingComplaints} laporan status menunggu/diproses yang memerlukan atensi cepat.";
            }
            if (empty($issues)) {
                $issues[] = 'Tidak ditemukan anomali atau penumpukan berkas kritis; seluruh unit berjalan dalam ambang kinerja normal.';
            }

            $conclusions = "Secara keseluruhan tata kelola administrasi {$schoolName} berada pada status {$healthLabel} ({$score}/100). Penguatan integrasi data antara Ketatausahaan, BOSP, Sarpras, dan Layanan Siswa telah mempercepat pemantauan pimpinan secara langsung.";

            $recommendations[] = $pendingDisp > 0 ? "Instruksikan Kepala Tata Usaha menuntaskan {$pendingDisp} disposisi tertunda dalam 2×24 jam kerja." : 'Pertahankan SLA penyelesaian disposisi surat masuk pada hari yang sama.';
            $recommendations[] = $lowStock > 0 ? "Terbitkan pengadaan stok kritis BHP ({$data['low_stock_items_sample']}) sesuai RKA/BOSP." : 'Pertahankan buffer stok gudang BHP minimal untuk kebutuhan 1 bulan KBM.';
            $recommendations[] = ($data['pending_tax_count'] ?? 0) > 0 ? "Lakukan rekonsiliasi BKU dan penyetoran {$data['pending_tax_count']} transaksi pajak sebelum penutupan buku bulanan." : 'Lanjutkan rekonsiliasi BKU dan pengarsipan digital berkas SPJ secara berkala.';

            $actionPlans[] = 'Minggu 1: Rapat koordinasi pimpinan & Kepala TU untuk kliring disposisi, pengaduan publik, serta berkas KP/KGB pegawai jatuh tempo.';
            $actionPlans[] = 'Minggu 2: Verifikasi fisik barang gudang stok minimum dan pembaruan jadwal pemeliharaan aset sarpras.';
            $actionPlans[] = 'Akhir Bulan: Audit gabungan kas BKU BOSP, kepatuhan setor pajak, dan pengarsipan dokumen eksekutif ke Digital Vault.';
        } elseif ($module === 'kepegawaian') {
            $total = (int) ($data['total_employees'] ?? 0);
            $certPct = (float) ($data['certified_teacher_pct'] ?? 0);
            $kpDue = (int) ($data['kp_due_count'] ?? 0);
            $kgbDue = (int) ($data['kgb_due_count'] ?? 0);
            $pppkExp = (int) ($data['pppk_expiring_count'] ?? 0);
            $pendingLeave = (int) ($data['pending_leaves_count'] ?? 0);

            $summary = "Analisis Kepegawaian & PTK {$schoolName} periode {$period} (Skor Kesiapan SDM: {$score}/100). Tercatat {$total} SDM aktif terdiri dari {$data['total_teachers']} guru dan {$data['total_staff']} tenaga kependidikan ({$data['pns_count']} PNS, {$data['pppk_count']} PPPK, {$data['honorer_count']} Honorer), dengan tingkat sertifikasi pendidik {$certPct}%.";
            $findings[] = "Proporsi tenaga pendidik bersertifikat mencapai {$data['certified_teachers']} dari {$data['total_teachers']} guru ({$certPct}%).";
            $findings[] = "Monitoring karir & hak ASN mendeteksi {$kpDue} pegawai mendekati Kenaikan Pangkat (KP) dan {$kgbDue} pegawai jatuh tempo KGB dalam 3-6 bulan.";
            $findings[] = "Status kontrak PPPK mendekati akhir masa perjanjian: {$pppkExp} orang; permohonan cuti menunggu persetujuan: {$pendingLeave} berkas.";

            $issues[] = ($kpDue + $kgbDue) > 0 ? "Sebanyak {$kpDue} usulan KP dan {$kgbDue} usulan KGB perlu pemberkasan segera agar tidak terjadi keterlambatan SK." : 'Jadwal KP dan KGB periode berjalan berada dalam kondisi terkendali.';
            if ($pppkExp > 0) {
                $issues[] = "Terdapat {$pppkExp} pegawai PPPK yang kontrak kerjanya berakhir dalam 6 bulan ke depan.";
            }
            if ($pendingLeave > 0) {
                $issues[] = "Ada {$pendingLeave} pengajuan cuti pegawai yang belum mendapat keputusan pimpinan.";
            }

            $conclusions = "Komposisi kepegawaian {$schoolName} stabil; tata kelola hak normatif ASN/PPPK perlu dijaga melalui pengingat berkas KP/KGB proaktif oleh Pengelola Kepegawaian TU.";
            $recommendations[] = 'Jadwalkan pemberkasan otomatis SIASN/BKN bagi pegawai berstatus jatuh tempo KP dan KGB.';
            $recommendations[] = 'Pastikan pemutakhiran DSO, DUK, serta arsip digital SK terbaru tiap PTK tersimpan di sistem kepegawaian.';
            $actionPlans[] = 'Minggu Ini: Review daftar Nominatif KP, KGB, dan perpanjangan kontrak PPPK bersama Kepala TU & Kepala Sekolah.';
        } elseif ($module === 'kesiswaan') {
            $active = (int) ($data['active_students'] ?? 0);
            $summary = "Analisis Kesiswaan {$schoolName} periode {$period}. Tercatat {$active} siswa aktif ({$data['students_male']} L / {$data['students_female']} P) dengan tingkat kehadiran hari ini {$data['today_attendance_rate_pct']}% ({$data['today_present_count']} hadir), {$data['achievements_count']} catatan prestasi ({$data['verified_achievements_count']} terverifikasi), serta {$data['violations_count']} catatan pelanggaran ({$data['violation_points_sum']} poin).";
            $findings[] = "Layanan kesejahteraan peserta didik mencatat {$data['scholarships_count']} penerima beasiswa (total Rp ".number_format((float) ($data['scholarships_amount'] ?? 0), 0, ',', '.').") dan {$data['student_mutations_count']} riwayat mutasi.";
            $findings[] = "Aktivitas gerbang hari ini tercatat {$data['exit_permits_today']} izin keluar sementara dan {$data['early_leaves_today']} pengajuan pulang cepat melalui piket/satpam.";
            $findings[] = "Pendampingan konseling tercatat {$data['guidance_records_count']} dokumen tindak lanjut pembinaan karakter.";
            $conclusions = 'Pembinaan kesiswaan dan pemantauan presensi berjalan sinergis antara Wali Kelas, BK, Kesiswaan, dan Piket TU.';
            $issues[] = ($data['violations_count'] ?? 0) > 0 ? "Perlu monitoring siswa dengan akumulasi {$data['violation_points_sum']} poin pelanggaran agar segera ditangani konseling preventif." : 'Belum ada penumpukan kasus disiplin; tetap jaga verifikasi prestasi harian.';
            $recommendations[] = 'Sinkronkan data presensi harian dan izin keluar sekolah dengan Portal Orang Tua serta Kios Pos Satpam.';
            $actionPlans[] = 'Bulan Berjalan: Rekap siswa berprestasi & pemantauan beasiswa PIP/KETM serta evaluasi siswa rawan alpa.';
        } elseif ($module === 'keuangan') {
            $income = (float) ($data['total_income'] ?? 0);
            $expense = (float) ($data['total_expense'] ?? 0);
            $balance = (float) ($data['cash_balance'] ?? 0);
            $absorption = (float) ($data['budget_absorption_pct'] ?? 0);
            $summary = "Analisis Keuangan BOSP & BKU {$schoolName} periode {$period} (Skor Tata Kelola: {$score}/100). Pagu anggaran terdata Rp ".number_format((float) ($data['total_budget_allocated'] ?? 0), 0, ',', '.').' dengan serapan '.$absorption.'%. Total penerimaan Rp '.number_format($income, 0, ',', '.').', belanja Rp '.number_format($expense, 0, ',', '.').', menghasilkan saldo kas berjalan Rp '.number_format($balance, 0, ',', '.').'.';
            $findings[] = "Serapan anggaran belanja kegiatan tercatat sebesar {$absorption}% pada {$data['budgets_count']} dokumen RKA/anggaran.";
            $findings[] = 'Kepatuhan perpajakan mencatat Rp '.number_format((float) ($data['tax_total_amount'] ?? 0), 0, ',', '.')." dari {$data['tax_records_count']} objek pajak ({$data['pending_tax_count']} belum berstatus disetor).";
            $findings[] = "Transaksi belum terverifikasi pada BKU: {$data['unverified_tx_count']} entri.";
            $conclusions = 'Pembukuan kas BOSP berada dalam koridor transparan; fokus pengawasan diarahkan pada kesesuaian realisasi triwulanan dan kelengkapan bukti setor pajak.';
            $issues[] = ($data['pending_tax_count'] ?? 0) > 0 ? "Terdapat {$data['pending_tax_count']} transaksi pajak belum disetor/dilengkapi NTPN." : 'Kewajiban pajak dan verifikasi transaksi BKU periode berjalan dalam kondisi tertib.';
            $recommendations[] = 'Lakukan rekonsiliasi saldo kas tunai & rekening bank penyalur BOSP sebelum pelaporan ARKAS.';
            $actionPlans[] = 'Akhir Bulan: Pemeriksaan kelengkapan kuitansi BKK, NTPN pajak, dan pengesahan BKU oleh Kepala Sekolah.';
        } elseif ($module === 'persuratan') {
            $inCount = (int) ($data['incoming_letters_count'] ?? 0);
            $outCount = (int) ($data['outgoing_letters_count'] ?? 0);
            $pending = (int) ($data['pending_dispositions_count'] ?? 0);
            $overdue = (int) ($data['overdue_dispositions_count'] ?? 0);
            $summary = "Analisis Tata Naskah Dinas, Disposisi & SPPD {$schoolName} periode {$period}. Tercatat {$inCount} surat masuk, {$outCount} surat keluar, ".($data['sppd_count'] ?? 0).' SPPD perjalanan dinas, serta '.($data['meeting_notes_count'] ?? 0).' notulen rapat. Sisa disposisi aktif belum selesai: '.$pending." berkas ({$overdue} melewati tenggat).";
            $findings[] = "Tingkat penyelesaian disposisi: {$data['completed_dispositions_count']} selesai berbanding {$pending} menunggu tindak lanjut.";
            $findings[] = "Administrasi SPPD tercatat {$data['sppd_count']} perjalanan dinas terhubung dengan arsip surat tugas.";
            $conclusions = 'Arus surat menyurat terdokumentasi digital dengan baik; percepatan respons disposisi menentukan efektivitas koordinasi antar wakil kepala sekolah.';
            $issues[] = $overdue > 0 ? "Terdapat {$overdue} disposisi melewati tenggat waktu penyelesaian yang berpotensi memperlambat tindak lanjut dinas." : ($pending > 0 ? "Masih ada {$pending} disposisi berjalan yang menunggu konfirmasi selesai." : 'Seluruh disposisi surat masuk telah tuntas tepat waktu.');
            $recommendations[] = 'Terapkan notifikasi harian bagi unit penerima disposisi dan lengkapi pindaian PDF pada setiap surat masuk/keluar.';
            $actionPlans[] = 'Setiap Jumat: Kliring agenda surat masuk-keluar dan verifikasi pertanggungjawaban SPPD oleh Staf Persuratan.';
        } elseif ($module === 'sarpras') {
            $assetsVal = number_format((float) ($data['total_assets_value'] ?? 0), 0, ',', '.');
            $summary = "Analisis Sarana Prasarana & KIB-KIR (SIPD e-BMD) {$schoolName} periode {$period}. Dari {$data['total_assets_count']} aset senilai total Rp {$assetsVal}, sebanyak {$data['assets_good_condition']} unit ({$data['assets_good_pct']}%) berstatus Baik, {$data['assets_minor_damage']} Rusak Ringan, dan {$data['assets_heavy_damage']} Rusak Berat. Cakupan KIR menjangkau {$data['rooms_with_kir']} dari {$data['total_rooms_count']} ruangan.";
            $findings[] = "KIB B (Peralatan & Mesin): {$data['kib_b_count']} unit; KIB E (Aset Tetap Lainnya): {$data['kib_e_count']} unit; usulan penghapusan aset: {$data['asset_disposals_count']} berkas.";
            $findings[] = "Antrean pemeliharaan sarana aktif tercatat {$data['pending_maintenance_count']} tiket belum selesai.";
            $conclusions = 'Pencatatan KIB dan KIR terstruktur sesuai kodifikasi SIPD e-BMD; pemeliharaan preventif aset rusak ringan penting untuk menekan biaya penggantian besar.';
            $issues[] = ($data['assets_heavy_damage'] ?? 0) > 0 ? "Aset Rusak Berat ({$data['assets_heavy_damage']} unit) dan {$data['pending_maintenance_count']} antrean pemeliharaan perlu prioritas jadwal perbaikan/penghapusan." : 'Sebaran kondisi aset dalam kategori sehat; lanjutkan validasi KIR per ruangan.';
            $recommendations[] = 'Jadwalkan perbaikan segera untuk aset Rusak Ringan dan tempel ulang QR Code label aset + lembar KIR di tiap ruangan.';
            $actionPlans[] = 'Triwulan Ini: Stock opname aset ruang kelas/lab dan pengajuan penghapusan resmi barang rusak berat.';
        } elseif ($module === 'gudang') {
            $low = (int) ($data['low_stock_goods_count'] ?? 0);
            $overdueBorrow = (int) ($data['overdue_borrowings_count'] ?? 0);
            $summary = "Analisis Persediaan Gudang & Barang Habis Pakai (BHP) {$schoolName} periode {$period}. Terdata {$data['total_goods_count']} jenis barang ({$data['bhp_goods_count']} barang habis pakai) dengan {$low} item menyentuh batas stok minimum ({$data['low_stock_items_sample']}). Peminjaman barang aktif: {$data['active_borrowings_count']} ({$overdueBorrow} melewati batas kembali).";
            $findings[] = "Sistem memantau ambang stok aman gudang secara real-time, dengan catatan {$data['stock_opnames_count']} riwayat stock opname.";
            $findings[] = $low > 0 ? "Item prioritas pengadaan ulang: {$data['low_stock_items_sample']}." : 'Seluruh item persediaan berada di atas batas minimum stok.';
            $conclusions = 'Pengelolaan keluar-masuk BHP berjalan tertib; ketepatan pengisian ulang barang stok kritis menjaga kelancaran KBM dan layanan TU.';
            $issues[] = ($low > 0 || $overdueBorrow > 0) ? "Perhatian pada {$low} barang stok kritis dan {$overdueBorrow} peminjaman barang yang belum dikembalikan melewati jadwal." : 'Tidak terdapat kekosongan stok BHP atau tunggakan pengembalian barang.';
            $recommendations[] = 'Susun daftar usulan pembelian barang stok minimum untuk pencairan dana BOSP/kebutuhan kantor periode berikutnya.';
            $actionPlans[] = 'Minggu 1: Pengambilan/pembelian ATK kritis dan penagihan pengembalian barang pinjaman jatuh tempo.';
        } elseif ($module === 'arsip') {
            $expiring = (int) ($data['expiring_archives_count'] ?? 0);
            $summary = "Analisis Kearsipan Digital & Retensi {$schoolName} periode {$period}. Tercatat {$data['total_archives_count']} dokumen arsip ({$data['active_archives_count']} Aktif, {$data['inactive_archives_count']} Inaktif), dengan {$data['archives_with_file_count']} dokumen telah dilampiri berkas digital dan {$expiring} dokumen mendekati/melewati masa retensi.";
            $findings[] = 'Digital Vault menyimpan indeks nomor klasifikasi arsip serta QR verifikasi dokumen secara terstruktur.';
            $findings[] = $expiring > 0 ? "Sebanyak {$expiring} arsip memasuki jadwal tinjauan pemindahan/penyusutan retensi dalam 6 bulan ke depan." : 'Seluruh arsip aktif masih berada dalam masa retensi aktif.';
            $conclusions = 'Tata kelola kearsipan siap mendukung audit dinas dan akreditasi sekolah melalui pelacakan cepat berbasis nomor klasifikasi.';
            $issues[] = ($data['total_archives_count'] > $data['archives_with_file_count']) ? 'Masih ada catatan arsip yang belum dilengkapi unggahan berkas digital (scan PDF).' : 'Digitalisasi file lampiran arsip berjalan lengkap.';
            $recommendations[] = 'Lakukan pemindaian digital untuk berkas yang baru dicatat metadata-nya serta jadwalkan penyusutan arsip habis retensi sesuai jadwal retensi arsip (JRA).';
            $actionPlans[] = 'Bulan Ini: Rekonsiliasi rak fisik arsip inaktif dan verifikasi lampiran PDF pada Digital Vault.';
        } elseif ($module === 'tamu') {
            $totalGuests = (int) ($data['total_guests_count'] ?? 0);
            $todayGuests = (int) ($data['guests_today'] ?? 0);
            $activeGuests = (int) ($data['guests_active'] ?? 0);
            $pendingComp = (int) ($data['complaints_pending_count'] ?? 0);
            $summary = "Analisis Pelayanan Publik, Buku Tamu & Kanal Pengaduan {$schoolName} periode {$period}. Terdata {$totalGuests} kunjungan tamu berfoto selfie & TTD digital ({$todayGuests} tamu hari ini, {$activeGuests} masih aktif di lokasi), {$data['library_visitors_today']} pemustaka perpustakaan hari ini, serta {$data['complaints_total_count']} tiket pengaduan publik ({$pendingComp} menunggu tindak lanjut).";
            $findings[] = 'Kiosk Tamu Mandiri, Kiosk Perpustakaan, dan Kanal Pengaduan Masyarakat terintegrasi real-time dengan monitoring pimpinan.';
            $findings[] = "Tingkat penyelesaian pengaduan masyarakat: {$data['complaints_resolved_count']} selesai dari {$data['complaints_total_count']} laporan.";
            $conclusions = 'Keterbukaan informasi dan layanan penerimaan tamu berjalan profesional dengan jejak audit digital yang rapi.';
            $issues[] = ($activeGuests > 0 || $pendingComp > 0) ? "Terdapat {$activeGuests} tamu belum tercatat check-out dan {$pendingComp} tiket aduan publik yang perlu penyelesaian cepat." : 'Kepatuhan check-out tamu dan penanganan pengaduan publik berjalan sangat baik.';
            $recommendations[] = 'Pastikan petugas Pos Satpam dan resepsionis mengecek status check-out setiap akhir jam layanan serta menindaklanjuti tiket pengaduan dalam 1×24 jam.';
            $actionPlans[] = 'Harian: Rekap kunjungan tamu, izin keluar siswa di Kios Satpam, dan monitoring tiket aspirasi publik.';
        } else {
            // Modul akademik_layanan atau modul khusus lainnya
            $summary = "Analisis Terpadu Kurikulum, Supervisi 6 Bidang, Literasi & Pembiasaan {$schoolName} periode {$period}. Tercatat {$data['subjects_count']} mata pelajaran, {$data['cbt_exams_count']} paket Ujian CBT, {$data['supervisions_count']} instrumen supervisi, {$data['library_books_count']} koleksi buku pustaka ({$data['library_active_loans_count']} dipinjam), {$data['tadarus_valid_ayahs']} ayat tadarus terverifikasi, dan {$data['tahfidz_records_count']} setoran tahfidz.";
            $findings[] = 'Ekosistem akademik SIS-SMA1LE menghubungkan CBT Anti-Curang, Supervisi 6 Bidang, Perpustakaan 3D Flip + Piagam Duta Literasi, serta Al-Qur\'an 30 Juz + Piagam Tadarus dalam satu basis data.';
            $findings[] = 'Data pembiasaan keagamaan dan literasi siswa/guru/TU terekam terukur berbasis rentang tanggal untuk pemeringkatan objektif.';
            $conclusions = 'Keterpaduan administrasi akademik dan ketatausahaan mendukung mutu layanan pembelajaran Permendikdasmen No. 13 Tahun 2025 secara optimal.';
            $issues[] = ($data['supervisions_count'] ?? 0) === 0 ? 'Catatan Supervisi 6 Bidang periode ini masih kosong; dorong penginputan hasil supervisi oleh pimpinan.' : 'Pastikan kelengkapan tindak lanjut hasil supervisi serta pengembalian buku pustaka tepat waktu.';
            $recommendations[] = 'Optimalkan sinkronisasi laporan Supervisi 6 Bidang, peringkat literasi pustaka, dan rekap tadarus untuk bahan evaluasi akhir semester.';
            $actionPlans[] = 'Bulan Ini: Tinjauan capaian supervisi antar-bidang dan penerbitan piagam apresiasi literasi serta tadarus terbaik.';
        }

        if (! empty($focusPrompt)) {
            $summary .= ' Fokus khusus pimpinan: "'.trim($focusPrompt).'".';
            $recommendations[] = 'Tindak lanjuti prioritas khusus pimpinan ("'.trim($focusPrompt).'") menggunakan data faktual di atas sebagai rujukan rapat koordinasi.';
        }

        return [
            'executive_summary' => $summary,
            'key_findings' => implode("\n• ", array_merge([''], $findings)),
            'conclusions' => $conclusions,
            'issues_identified' => implode("\n• ", array_merge([''], $issues)),
            'recommendations' => implode("\n• ", array_merge([''], $recommendations)),
            'action_plan' => implode("\n• ", array_merge([''], $actionPlans)),
        ];
    }

    /**
     * Panggil LLM eksternal (Google Gemini / OpenAI / Custom) dengan timeout cepat & model fallback.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>|null
     */
    protected static function callExternalAi(
        AiSetting $setting,
        string $module,
        string $period,
        array $data,
        ?string $focusPrompt = null
    ): ?array {
        $school = SchoolIdentity::current();
        $schoolName = $school->name ?: 'SMAN 1 Lengkong';

        $focusLine = ! empty($focusPrompt)
            ? "\nFokus / Permintaan Khusus Pimpinan: \"".trim($focusPrompt)."\"\n"
            : '';

        $prompt = "Anda menyusun Laporan Analisis Eksekutif berbasis fakta untuk {$schoolName} (Aplikasi SIS-SMA1LE).\n".
            "Modul: {$module} | Periode: {$period}{$focusLine}\n".
            "Data Faktual Database (HANYA gunakan angka di bawah ini, DILARANG mengarang data):\n".
            json_encode($data, JSON_UNESCAPED_UNICODE)."\n\n".
            "Berikan output JSON VALID persis dengan 6 kunci string bahasa Indonesia formal, ringkas, tajam, dan siap dibaca Kepala Sekolah:\n".
            "{\n".
            '  "executive_summary": "1 paragraf padat merangkum kondisi nyata beserta angka kunci & skor kesiapan",'."\n".
            '  "key_findings": "• poin 1\n• poin 2\n• poin 3",'."\n".
            '  "conclusions": "1 paragraf kesimpulan manajerial",'."\n".
            '  "issues_identified": "• kendala/risiko 1 berdasar data\n• kendala 2",'."\n".
            '  "recommendations": "• rekomendasi strategis spesifik 1\n• rekomendasi 2",'."\n".
            '  "action_plan": "• Minggu 1: ...\n• Minggu 2: ..."'."\n".
            '}';

        $systemInstruction = $setting->system_prompt
            ?: 'Anda adalah Asisten Eksekutif AI Ketatausahaan & Manajemen Sekolah SIS-SMA1LE. Analisis fakta aktual dari database dengan objektif, cepat, akurat, dan selalu dalam format JSON valid.';

        if ($setting->provider === 'openai' || $setting->provider === 'custom') {
            return self::callOpenAiCompatible($setting, $systemInstruction, $prompt);
        }

        if ($setting->provider === 'gemini') {
            return self::callGeminiWithCascade($setting, $systemInstruction, $prompt);
        }

        return null;
    }

    /**
     * Eksekusi Google Gemini dengan cascade model cepat & budget waktu total terkontrol.
     *
     * @return array<string, string>|null
     */
    protected static function callGeminiWithCascade(
        AiSetting $setting,
        string $systemInstruction,
        string $prompt
    ): ?array {
        $apiKey = $setting->getEffectiveApiKey();
        if (empty($apiKey)) {
            return null;
        }

        $primaryModel = self::resolveGeminiModel((string) ($setting->model ?: 'gemini-flash-lite-latest'));

        $modelsToTry = array_values(array_unique(array_filter([
            $primaryModel,
            'gemini-flash-lite-latest',
            'gemini-3.1-flash-lite',
            'gemini-3.5-flash',
            'gemini-flash-latest',
        ])));

        $budgetStart = microtime(true);
        $maxBudgetSeconds = 19.0;

        foreach ($modelsToTry as $index => $model) {
            $elapsed = microtime(true) - $budgetStart;
            // Hentikan cascade bila budget eksekusi habis agar fallback instan tetap aman (<30s PHP limit)
            if ($index > 0 && $elapsed >= $maxBudgetSeconds) {
                break;
            }

            $attemptTimeout = $index === 0
                ? 10
                : max(5, min(10, (int) ceil($maxBudgetSeconds - $elapsed)));

            $baseEndpoint = ! empty($setting->api_endpoint)
                ? rtrim(trim((string) $setting->api_endpoint), '/')
                : "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

            $endpoint = str_contains($baseEndpoint, '?key=')
                ? $baseEndpoint
                : $baseEndpoint.(str_contains($baseEndpoint, '?') ? '&' : '?').'key='.$apiKey;

            try {
                $response = Http::connectTimeout(4)
                    ->timeout($attemptTimeout)
                    ->withoutVerifying()
                    ->post($endpoint, [
                        'systemInstruction' => [
                            'parts' => [
                                ['text' => $systemInstruction],
                            ],
                        ],
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => max(0.1, min(1.5, (float) $setting->temperature)),
                            'maxOutputTokens' => max(3072, (int) $setting->max_tokens),
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                if ($response->successful()) {
                    $text = (string) $response->json('candidates.0.content.parts.0.text', '');
                    $parsed = self::extractJsonFromText($text);
                    if ($parsed !== null) {
                        $normalized = self::normalizeAiPayload($parsed);
                        if (! empty($normalized['executive_summary'])) {
                            $normalized['_engine'] = "Google Gemini ({$model}) Online";

                            return $normalized;
                        }
                    }
                } else {
                    Log::warning("Google Gemini API Error [{$model}]: HTTP {$response->status()} - ".substr($response->body(), 0, 220));
                }
            } catch (\Throwable $e) {
                Log::warning("Google Gemini Exception [{$model}]: ".$e->getMessage());
            }
        }

        return null;
    }

    /**
     * Eksekusi OpenAI atau Custom OpenAI-Compatible Endpoint (Ollama / LocalAI / OpenRouter).
     *
     * @return array<string, string>|null
     */
    protected static function callOpenAiCompatible(AiSetting $setting, string $systemInstruction, string $prompt): ?array
    {
        $endpoint = ! empty($setting->api_endpoint)
            ? trim((string) $setting->api_endpoint)
            : 'https://api.openai.com/v1/chat/completions';

        $model = trim((string) ($setting->model ?: 'gpt-4o-mini'));
        $request = Http::timeout(15)->withoutVerifying();
        $key = $setting->getEffectiveApiKey();
        if (! empty($key)) {
            $request = $request->withToken($key);
        }

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemInstruction],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => max(0.1, min(1.5, (float) $setting->temperature)),
        ];

        if ($setting->provider === 'openai') {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $response = $request->post($endpoint, $payload);
        if ($response->successful()) {
            $content = (string) ($response->json('choices.0.message.content') ?? $response->json('response') ?? '');
            $parsed = self::extractJsonFromText($content);
            if ($parsed !== null) {
                $normalized = self::normalizeAiPayload($parsed);
                if (! empty($normalized['executive_summary'])) {
                    $providerTitle = $setting->provider === 'openai' ? 'OpenAI' : 'Custom LLM';
                    $normalized['_engine'] = "{$providerTitle} ({$model})";

                    return $normalized;
                }
            }
        }

        return null;
    }

    /**
     * Ekstrak JSON dari teks respons LLM (mengatasi markdown code fence atau teks pengantar).
     *
     * @return array<string, mixed>|null
     */
    protected static function extractJsonFromText(string $text): ?array
    {
        $clean = trim($text);
        if ($clean === '') {
            return null;
        }

        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean) ?? $clean;
        $decoded = json_decode(trim($clean), true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $clean, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Normalisasi kunci & format field JSON menjadi 6 bagian teks rapi.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, string>
     */
    protected static function normalizeAiPayload(array $raw): array
    {
        $map = [
            'executive_summary' => ['executive_summary', 'executiveSummary', 'ringkasan_eksekutif'],
            'key_findings' => ['key_findings', 'keyFindings', 'temuan_kunci'],
            'conclusions' => ['conclusions', 'conclusion', 'kesimpulan'],
            'issues_identified' => ['issues_identified', 'issuesIdentified', 'permasalahan'],
            'recommendations' => ['recommendations', 'recommendation', 'rekomendasi'],
            'action_plan' => ['action_plan', 'actionPlan', 'rencana_tindak_lanjut'],
        ];

        $out = [];
        foreach ($map as $canonical => $aliases) {
            $value = null;
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $raw) && $raw[$alias] !== null && $raw[$alias] !== '') {
                    $value = $raw[$alias];
                    break;
                }
            }

            if (is_array($value)) {
                $flat = array_map(static function ($item): string {
                    if (is_array($item)) {
                        return implode(': ', array_map(static fn ($v): string => is_scalar($v) ? (string) $v : json_encode($v), $item));
                    }

                    return (string) $item;
                }, $value);
                $out[$canonical] = implode("\n• ", array_merge([''], array_filter($flat, static fn ($v) => trim($v) !== '')));
            } elseif (is_string($value) || is_numeric($value)) {
                $out[$canonical] = trim((string) $value);
            } else {
                $out[$canonical] = '';
            }
        }

        return $out;
    }

    /**
     * Gabungkan hasil LLM eksternal dengan baseline lokal apabila ada bagian yang kosong.
     *
     * @param  array<string, string>  $external
     * @param  array<string, string>  $baseline
     * @return array<string, string>
     */
    protected static function mergeWithBaseline(array $external, array $baseline): array
    {
        $merged = [];
        foreach (['executive_summary', 'key_findings', 'conclusions', 'issues_identified', 'recommendations', 'action_plan'] as $key) {
            $val = trim((string) ($external[$key] ?? ''));
            $merged[$key] = $val !== '' ? $val : (string) ($baseline[$key] ?? '');
        }

        return $merged;
    }

    /**
     * Test live connection to Google Gemini API.
     *
     * @return array<string, mixed>
     */
    public static function testGeminiConnection(?string $apiKey = null, ?string $model = null): array
    {
        $setting = AiSetting::current();
        $key = trim((string) ($apiKey ?: $setting->getEffectiveApiKey()));
        $rawModel = trim((string) ($model ?: ($setting->model ?: 'gemini-flash-lite-latest')));

        if ($key === '') {
            return [
                'success' => false,
                'message' => 'API Key belum disetel. Masukkan API Key Google Gemini atau atur di file .env (GEMINI_API_KEY).',
            ];
        }

        $targetModel = ltrim($rawModel, 'models/');
        $effectiveModel = self::resolveGeminiModel($targetModel);

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$effectiveModel}:generateContent?key={$key}";
        $startTime = microtime(true);

        try {
            $response = Http::timeout(15)->withoutVerifying()->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => 'Ping'],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'maxOutputTokens' => 8,
                ],
            ]);

            $elapsedMs = round((microtime(true) - $startTime) * 1000);

            if ($response->successful()) {
                $switchNote = $effectiveModel !== $targetModel ? " (Dialihkan dari {$targetModel} ke {$effectiveModel})" : '';

                return [
                    'success' => true,
                    'latency_ms' => $elapsedMs,
                    'model' => $effectiveModel,
                    'message' => "Koneksi Google Gemini Online BERHASIL! Model: {$effectiveModel}{$switchNote}, Respon: {$elapsedMs}ms.",
                ];
            }

            $errorMsg = $response->json('error.message') ?: $response->body();

            return [
                'success' => false,
                'status_code' => $response->status(),
                'message' => "Koneksi ke Google Gemini gagal (HTTP {$response->status()}): {$errorMsg}",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Koneksi ke Google Gemini gagal: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Petakan alias atau nama model Gemini lawas ke model aktif yang direkomendasikan.
     */
    protected static function resolveGeminiModel(string $rawModel): string
    {
        $normalized = ltrim(trim($rawModel), 'models/');

        return self::RETIRED_GEMINI_ALIASES[$normalized] ?? ($normalized !== '' ? $normalized : 'gemini-flash-lite-latest');
    }

    /**
     * Simpan laporan ke tabel ai_reports dengan aman terhadap kolom tambahan.
     *
     * @param  array<string, string>  $analysis
     * @param  array<string, mixed>  $groundTruth
     * @return array<string, mixed>
     */
    protected static function saveReport(
        string $module,
        string $period,
        array $analysis,
        array $groundTruth,
        string $engineUsed,
        int $latencyMs,
        int $healthScore,
        ?string $focusPrompt = null
    ): array {
        $payload = [
            'module' => $module,
            'period' => $period,
            'executive_summary' => $analysis['executive_summary'] ?? '',
            'key_findings' => $analysis['key_findings'] ?? '',
            'conclusions' => $analysis['conclusions'] ?? '',
            'issues_identified' => $analysis['issues_identified'] ?? '',
            'recommendations' => $analysis['recommendations'] ?? '',
            'action_plan' => $analysis['action_plan'] ?? '',
            'supporting_data' => $groundTruth,
            'created_by_user_id' => Auth::id(),
        ];

        if (Schema::hasTable('ai_reports')) {
            if (Schema::hasColumn('ai_reports', 'engine_used')) {
                $payload['engine_used'] = $engineUsed;
            }
            if (Schema::hasColumn('ai_reports', 'latency_ms')) {
                $payload['latency_ms'] = $latencyMs;
            }
            if (Schema::hasColumn('ai_reports', 'health_score')) {
                $payload['health_score'] = $healthScore;
            }
            if (Schema::hasColumn('ai_reports', 'focus_prompt')) {
                $payload['focus_prompt'] = $focusPrompt;
            }
        }

        $report = AiReport::create($payload);

        return array_merge($analysis, [
            'id' => $report->id,
            'module' => $module,
            'module_label' => $report->module_label,
            'period' => $period,
            'engine_used' => $engineUsed,
            'latency_ms' => $latencyMs,
            'health_score' => $healthScore,
            'focus_prompt' => $focusPrompt,
            'created_at' => $report->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
            'supporting_data' => $groundTruth,
            'show_url' => route('ai.show', $report->id),
            'print_url' => route('ai.print', $report->id),
        ]);
    }
}
