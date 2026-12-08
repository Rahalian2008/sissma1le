<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Models\SchoolIdentity;
use App\Models\Teacher;
use App\Services\AccountCodeService;
use App\Services\AuditTrailService;
use App\Services\BkuLedgerService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BkuController extends Controller
{
    public function index(Request $request): View
    {
        $filtered = $this->resolveFilteredTransactions($request);
        $transactions = $filtered['transactions'];
        $month = $filtered['month'];
        $year = $filtered['year'];
        $source = $filtered['source'];
        $expenditureType = $filtered['expenditureType'];
        $q = $filtered['q'];

        $totalDebit = $transactions->sum('debit');
        $totalCredit = $transactions->sum('credit');
        $netBalance = $totalDebit - $totalCredit;

        $metrics = BkuLedgerService::getSummaryMetrics((int) $year);
        $accountCodesCount = count(AccountCodeService::all());

        return view('finance.bku.index', compact(
            'transactions',
            'month',
            'year',
            'source',
            'expenditureType',
            'q',
            'totalDebit',
            'totalCredit',
            'netBalance',
            'metrics',
            'accountCodesCount'
        ));
    }

    public function print(Request $request): View
    {
        $filtered = $this->resolveFilteredTransactions($request);
        $transactions = $filtered['transactions'];
        $month = $filtered['month'];
        $year = $filtered['year'];
        $source = $filtered['source'];

        $totalDebit = $transactions->sum('debit');
        $totalCredit = $transactions->sum('credit');
        $closingBalance = $totalDebit - $totalCredit;

        $school = SchoolIdentity::current();
        $headmaster = Teacher::getHeadmaster();
        $treasurer = Teacher::getTreasurer();

        AuditTrailService::log('print', 'bku', "Mencetak Buku Kas Umum (BKU) Bulan {$month}/{$year}");

        return view('finance.bku.print', compact('transactions', 'month', 'year', 'source', 'totalDebit', 'totalCredit', 'closingBalance', 'school', 'headmaster', 'treasurer'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filtered = $this->resolveFilteredTransactions($request);
        $transactions = $filtered['transactions'];
        $month = $filtered['month'];
        $year = $filtered['year'];

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"bku-sma1le-{$year}-{$month}.csv\"",
        ];

        return response()->stream(function () use ($transactions): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['No. Bukti', 'Tanggal', 'Kode Rekening', 'Program RKAS (8 SNP)', 'Kegiatan RKAS', 'Uraian Transaksi', 'Penerimaan (Debit)', 'Pengeluaran (Kredit)', 'Saldo Kas', 'Penerima/Penyetor']);

            foreach ($transactions as $t) {
                fputcsv($output, [
                    $t->evidence_number,
                    $t->transaction_date?->format('d/m/Y') ?? '-',
                    $t->account_code ?: ($t->budgetItem?->account_code ?? '-'),
                    $t->budgetItem?->program_name ?? '-',
                    $t->budgetItem?->activity_name ?? '-',
                    $t->description,
                    $t->debit,
                    $t->credit,
                    $t->running_balance,
                    $t->recipient_or_payer,
                ]);
            }

            fclose($output);
        }, 200, $headers);
    }

    /**
     * Ambil daftar transaksi BKU terfilter sesuai bulan, tahun, sumber dana, jenis belanja, dan kata kunci.
     *
     * @return array{
     *     transactions: Collection<int, CashTransaction>,
     *     month: string,
     *     year: string,
     *     source: string,
     *     expenditureType: string,
     *     q: string
     * }
     */
    protected function resolveFilteredTransactions(Request $request): array
    {
        $month = (string) $request->query('month', date('m'));
        $year = (string) $request->query('year', date('Y'));
        $source = (string) $request->query('source', 'all');
        $expenditureType = (string) $request->query('expenditure_type', 'all');
        $q = trim((string) $request->query('q', ''));

        $query = CashTransaction::with('budgetItem')
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $month);

        if ($source !== 'all') {
            $query->where('funding_source', $source);
        }

        if ($expenditureType === 'operasi') {
            $query->where('account_code', 'like', '5.1%');
        } elseif ($expenditureType === 'modal') {
            $query->where('account_code', 'like', '5.2%');
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('description', 'like', "%{$q}%")
                    ->orWhere('evidence_number', 'like', "%{$q}%")
                    ->orWhere('account_code', 'like', "%{$q}%")
                    ->orWhere('recipient_or_payer', 'like', "%{$q}%");
            });
        }

        $transactions = $query->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return compact('transactions', 'month', 'year', 'source', 'expenditureType', 'q');
    }
}
