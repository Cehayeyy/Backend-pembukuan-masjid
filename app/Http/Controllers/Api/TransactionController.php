<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JournalEngineService;
use BackedEnum;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function masterData(Request $request)
    {
        $entityId = $request->user()->entity_id;

        $funds = DB::table('funds')
            ->where('entity_id', $entityId)
            ->where('is_active', true)
            ->orderBy('restriction_type')
            ->orderBy('name')
            ->get();

        $cashBalances = DB::table('journal_details as jd')
            ->join('journals as j', 'j.id', '=', 'jd.journal_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
            ->where('j.entity_id', $entityId)
            ->whereIn('coa.code', ['1-101', '1-111', '1-112'])
            ->groupBy('jd.fund_id')
            ->select(
                'jd.fund_id',
                DB::raw('COALESCE(SUM(jd.debit) - SUM(jd.credit), 0) as cash_balance')
            )
            ->pluck('cash_balance', 'fund_id');

        $netAssetBalances = DB::table('journal_details as jd')
            ->join('journals as j', 'j.id', '=', 'jd.journal_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
            ->where('j.entity_id', $entityId)
            ->whereIn('coa.group_type', ['revenue', 'expense', 'net_asset'])
            ->groupBy('jd.fund_id')
            ->select(
                'jd.fund_id',
                DB::raw('COALESCE(SUM(jd.credit) - SUM(jd.debit), 0) as net_balance')
            )
            ->pluck('net_balance', 'fund_id');

        $funds = $funds->map(function ($fund) use ($cashBalances, $netAssetBalances) {
            $fund->cash_balance = (int) ($cashBalances[$fund->id] ?? 0);
            $fund->available_balance = (int) ($netAssetBalances[$fund->id] ?? $fund->cash_balance);

            return $fund;
        });

        return response()->json([
            'funds' => $funds,
            'accounts' => DB::table('chart_of_accounts')
                ->where('entity_id', $entityId)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(),
            'parties' => DB::table('parties')
                ->where('entity_id', $entityId)
                ->get(),
            'periods' => DB::table('periods')
                ->where('entity_id', $entityId)
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->get(),
        ]);
    }

    public function nextReference(Request $request, JournalEngineService $engine)
    {
        $date = $request->query('date', now()->toDateString());

        return response()->json([
            'reference_number' => $engine->nextReferenceNumber($request->user()->entity_id, $date),
        ]);
    }

    public function index(Request $request)
    {
        $entityId = $request->user()->entity_id;

        $query = DB::table('transactions')
            ->join('funds', 'funds.id', '=', 'transactions.fund_id')
            ->leftJoin('users as creator', 'creator.id', '=', 'transactions.created_by')
            ->where('transactions.entity_id', $entityId)
            ->select(
                'transactions.*',
                'funds.name as fund_name',
                'funds.restriction_type',
                'creator.name as created_by_name'
            )
            ->orderByDesc('transactions.transaction_date')
            ->orderByDesc('transactions.id');

        if ($request->filled('fund_id')) {
            $query->where('transactions.fund_id', $request->fund_id);
        }

        if ($request->filled('type') && in_array($request->type, ['receipt', 'payment', 'transfer'], true)) {
            $query->where('transactions.type', $request->type);
        }

        if ($request->filled('start_date')) {
            $query->where('transactions.transaction_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('transactions.transaction_date', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(function ($q) use ($term): void {
                $q->where('transactions.description', 'like', $term)
                    ->orWhere('transactions.reference_number', 'like', $term)
                    ->orWhere('funds.name', 'like', $term);
            });
        }

        $limit = min(max((int) $request->query('limit', 200), 1), 500);
        $transactions = $query->limit($limit)->get();

        if ($transactions->isEmpty()) {
            return response()->json([]);
        }

        $trxIds = $transactions->pluck('id')->all();

        $journals = DB::table('journals')
            ->leftJoin('users as juser', 'juser.id', '=', 'journals.created_by')
            ->whereIn('journals.transaction_id', $trxIds)
            ->select(
                'journals.id',
                'journals.transaction_id',
                'journals.journal_number',
                'journals.journal_date',
                'journals.type',
                'journals.description',
                'journals.created_at',
                'juser.name as user_name'
            )
            ->orderBy('journals.id')
            ->get();

        $journalIds = $journals->pluck('id')->all();

        $details = DB::table('journal_details as jd')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
            ->join('funds as f', 'f.id', '=', 'jd.fund_id')
            ->whereIn('jd.journal_id', $journalIds)
            ->select(
                'jd.journal_id',
                'coa.code as account_code',
                'coa.name as account_name',
                'f.name as fund_name',
                'jd.function_tag',
                'jd.debit',
                'jd.credit',
                'jd.memo'
            )
            ->orderBy('jd.id')
            ->get()
            ->groupBy('journal_id');

        $journalsByTrx = $journals->groupBy('transaction_id');

        $enriched = $transactions->map(function ($trx) use ($journalsByTrx, $details) {
            $trxJournals = $journalsByTrx->get($trx->id, collect());
            $origJournal = $trxJournals->firstWhere('type', '!=', 'reversing');
            $revJournal = $trxJournals->firstWhere('type', 'reversing');

            $trx->journal_number = $origJournal?->journal_number;
            $trx->journal_lines = $origJournal ? ($details->get($origJournal->id, collect())->values()) : [];

            if ($revJournal) {
                $reason = $revJournal->description;
                if (preg_match('/Jurnal Pembalik\s*\([^)]+\):\s*(.+)$/u', (string) $revJournal->description, $m)) {
                    $reason = trim($m[1]);
                }

                $trx->reversal_info = [
                    'reversing_journal_number' => $revJournal->journal_number,
                    'reversed_at' => $revJournal->created_at,
                    'reversed_date' => $revJournal->journal_date,
                    'reversed_by_name' => $revJournal->user_name,
                    'reason' => $reason,
                    'lines' => $details->get($revJournal->id, collect())->values(),
                ];
            } else {
                $trx->reversal_info = null;
            }

            return $trx;
        });

        return response()->json($enriched->values());
    }

    public function store(Request $request, JournalEngineService $engine)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'type' => 'required|in:receipt,payment,transfer',
            'fund_id' => 'required|integer',
            'party_id' => 'nullable|integer',
            'source_account_id' => 'nullable|integer',
            'destination_account_id' => 'nullable|integer',
            'expense_account_id' => 'nullable|integer',
            'function_tag' => 'nullable|in:program,admin_general,fundraising,none',
            'amount' => 'required|integer|min:1',
            'description' => 'required|string|max:255',
            'supervisor_override' => 'nullable|boolean',
        ]);

        try {
            $trx = $engine->createTransaction(
                $validated,
                $request->user()->id,
                $request->user()->entity_id
            );

            return response()->json([
                'message' => 'Transaksi dan jurnal otomatis berhasil dicatat.',
                'data' => $trx,
            ], 201);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function reverse(Request $request, int $id, JournalEngineService $engine)
    {
        $role = $request->user()->role;
        $roleValue = $role instanceof BackedEnum ? $role->value : $role;

        if ($roleValue !== 'bendahara') {
            return response()->json([
                'message' => 'Hanya Bendahara yang dapat membuat jurnal pembalik.',
            ], 403);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        if ($reason === '') {
            $reason = 'Koreksi input transaksi';
        }

        try {
            $revId = $engine->reverseTransaction(
                $id,
                $request->user()->id,
                $request->user()->entity_id,
                $reason
            );

            return response()->json([
                'message' => 'Jurnal pembalik berhasil dibuat.',
                'reversing_journal_id' => $revId,
            ]);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
