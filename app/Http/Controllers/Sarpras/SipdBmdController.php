<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\SchoolIdentity;
use App\Services\AuditTrailService;
use App\Services\SipdBmdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SipdBmdController extends Controller
{
    /**
     * Tampilkan halaman utama Pencarian & Katalog Kodefikasi SIPD e-BMD (Permendagri No. 108/2016 & 47/2021).
     */
    public function index(Request $request): View
    {
        $school = SchoolIdentity::first() ?? new SchoolIdentity;
        $kib = strtoupper((string) $request->query('kib', 'ALL'));
        $selectedCategory = (string) $request->query('category', 'ALL');
        $q = (string) $request->query('q', '');

        $kibCategories = SipdBmdService::getKibCategories();
        $kibCounts = SipdBmdService::getKibCounts();
        $categories = SipdBmdService::getCategories($kib !== 'ALL' ? $kib : null);
        $items = SipdBmdService::searchCodes($q, $kib, 1000, $selectedCategory !== 'ALL' ? $selectedCategory : null);
        $totalItems = $kibCounts['ALL'] ?? count(SipdBmdService::getStandardCodes());
        $instansi = SipdBmdService::getOfficialSchoolHierarchy();

        return view('sarpras.sipd_bmd.index', compact(
            'school',
            'kibCategories',
            'kibCounts',
            'categories',
            'selectedCategory',
            'items',
            'kib',
            'q',
            'totalItems',
            'instansi'
        ));
    }

    /**
     * API Pencarian Real-Time SIPD e-BMD via JSON dari Database.
     */
    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q');
        $kib = $request->query('kib');
        $category = $request->query('category');
        $limit = min(1000, max(50, (int) $request->query('limit', 1000)));
        $results = SipdBmdService::searchCodes($q, $kib, $limit, $category);

        return response()->json([
            'status' => 'success',
            'total' => count($results),
            'data' => $results,
        ]);
    }

    /**
     * API Pencarian Cerdas Permendagri No. 108/2016 & 47/2021.
     */
    public function onlineSearch(Request $request): JsonResponse
    {
        $q = (string) $request->query('q', '');
        $kib = $request->query('kib');
        $results = SipdBmdService::searchOnline($q, $kib, 150);

        return response()->json([
            'status' => 'success',
            'query' => $q,
            'kib' => $kib ?: 'ALL',
            'is_online' => true,
            'source' => 'Database & Classifier Permendagri 108/2016 & 47/2021',
            'total' => count($results),
            'data' => $results,
        ]);
    }

    /**
     * Simpan kode barang SIPD e-BMD baru atau hasil klasifikasi ke dalam database.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'kib' => ['required', 'string', 'in:A,B,C,D,E,F,BHP'],
            'unit' => ['required', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:120'],
            'specification' => ['nullable', 'string', 'max:1000'],
        ]);

        $record = SipdBmdService::storeCustomCode($validated);

        AuditTrailService::log(
            'create',
            'sarpras',
            "Menambahkan kode barang katalog SIPD e-BMD ke database: [{$record->code}] {$record->name} (KIB-{$record->kib})"
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => "Kode barang [{$record->code}] {$record->name} berhasil disimpan ke database katalog.",
                'data' => [
                    'code' => $record->code,
                    'name' => $record->name,
                    'kib' => $record->kib,
                    'unit' => $record->unit,
                    'category' => $record->category,
                    'specification' => (string) ($record->specification ?? ''),
                    'is_custom' => true,
                ],
            ]);
        }

        return back()->with('success', "Kode barang [{$record->code}] {$record->name} berhasil ditambahkan ke database katalog SIPD e-BMD.");
    }
}
