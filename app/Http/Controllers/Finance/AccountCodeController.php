<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\AccountCodeService;
use App\Services\AuditTrailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountCodeController extends Controller
{
    /**
     * Katalog Resmi Kode Rekening Belanja BOS, Program 8 SNP & Kegiatan RKAS (Permendikdasmen 8/2025 & Kepmendagri 900.1.15.5).
     */
    public function index(Request $request): View
    {
        $category = (string) $request->query('category', 'ALL');
        $expenditureType = (string) $request->query('expenditure_type', 'ALL');
        $q = (string) $request->query('q', '');

        $allItems = AccountCodeService::all();
        $items = AccountCodeService::search($q, $category, $expenditureType);
        $categories = AccountCodeService::categories();
        $regulationHighlights = AccountCodeService::getBospRegulationHighlights();

        $totalCount = count($allItems);
        $operasiCount = count(array_filter($allItems, fn (array $item): bool => ($item['expenditure_type'] ?? '') === 'Belanja Operasi'));
        $modalCount = count(array_filter($allItems, fn (array $item): bool => ($item['expenditure_type'] ?? '') === 'Belanja Modal'));

        return view('finance.account_codes.index', compact(
            'items',
            'categories',
            'regulationHighlights',
            'category',
            'expenditureType',
            'q',
            'totalCount',
            'operasiCount',
            'modalCount'
        ));
    }

    /**
     * API Pencarian Katalog Kode Rekening BOS & Kegiatan RKAS secara JSON.
     */
    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q');
        $category = $request->query('category', 'ALL');
        $expenditureType = $request->query('expenditure_type', 'ALL');

        $results = AccountCodeService::search($q, $category, $expenditureType);

        return response()->json([
            'status' => 'success',
            'total' => count($results),
            'data' => $results,
        ]);
    }

    /**
     * Tambah kode rekening belanja BOS / kegiatan RKAS baru ke database.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:255'],
            'expenditure_type' => ['required', 'string', 'in:Belanja Operasi,Belanja Modal'],
            'snp_category' => ['required', 'string', 'max:60'],
            'program_name' => ['required', 'string', 'max:160'],
            'activity_code' => ['nullable', 'string', 'max:30'],
            'activity_name' => ['required', 'string', 'max:255'],
            'bosp_component' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $record = AccountCodeService::storeCustomCode($validated);

        AuditTrailService::log(
            'create',
            'keuangan',
            "Menambahkan kode rekening RKAS/BOS ke database: [{$record->code}] {$record->activity_name} ({$record->program_name})"
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => "Kode rekening [{$record->code}] berhasil disimpan ke database RKAS.",
                'data' => [
                    'id' => $record->id,
                    'code' => $record->code,
                    'account_name' => $record->account_name,
                    'expenditure_type' => $record->expenditure_type,
                    'program' => $record->program_name,
                    'snp_category' => $record->snp_category,
                    'category' => $record->snp_category,
                    'activity_code' => $record->activity_code,
                    'activity' => $record->activity_name,
                    'bosp_component' => $record->bosp_component,
                    'description' => (string) ($record->description ?? ''),
                    'is_bos_eligible' => true,
                    'is_custom' => true,
                ],
            ]);
        }

        return back()->with('success', "Kode rekening [{$record->code}] {$record->activity_name} berhasil disimpan ke database.");
    }
}
