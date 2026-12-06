<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Menghitung saldo tiap akun dari journal_details
     */
    private function getAccountBalances(int $entityId, ?string $startDate = null, ?string $endDate = null)
    {
        $query = DB::table('chart_of_accounts as coa')
            ->leftJoin('journal_details as jd', 'jd.account_id', '=', 'coa.id')
            ->leftJoin('journals as j', function ($join) use ($entityId, $startDate, $endDate) {
                $join->on('j.id', '=', 'jd.journal_id')
                    ->where('j.entity_id', '=', $entityId);
                if ($startDate) {
                    $join->where('j.journal_date', '>=', $startDate);
                }
                if ($endDate) {
                    $join->where('j.journal_date', '<=', $endDate);
                }
            })
            ->where('coa.entity_id', $entityId)
            ->groupBy('coa.id', 'coa.code', 'coa.name', 'coa.group_type', 'coa.normal_balance', 'coa.restriction_class', 'coa.cash_flow_category')
            ->select(
                'coa.id',
                'coa.code',
                'coa.name',
                'coa.group_type',
                'coa.normal_balance',
                'coa.restriction_class',
                'coa.cash_flow_category',
                DB::raw('COALESCE(SUM(CASE WHEN j.id IS NOT NULL THEN jd.debit ELSE 0 END), 0) as total_debit'),
                DB::raw('COALESCE(SUM(CASE WHEN j.id IS NOT NULL THEN jd.credit ELSE 0 END), 0) as total_credit')
            )
            ->orderBy('coa.code')
            ->get();

        return $query->map(function ($row) {
            $debit = (int) $row->total_debit;
            $credit = (int) $row->total_credit;
            $balance = ($row->normal_balance === 'debit') ? ($debit - $credit) : ($credit - $debit);
            $row->total_debit = $debit;
            $row->total_credit = $credit;
            $row->balance = $balance;

            return $row;
        });
    }

    /**
     * 1. Neraca Saldo (Trial Balance)
     */
    public function getTrialBalance(int $entityId, ?string $startDate = null, ?string $endDate = null): array
    {
        $accounts = $this->getAccountBalances($entityId, $startDate, $endDate)
            ->filter(fn ($a) => $a->total_debit > 0 || $a->total_credit > 0)
            ->values();

        $sumDebit = $accounts->sum('total_debit');
        $sumCredit = $accounts->sum('total_credit');

        return [
            'accounts' => $accounts,
            'total_debit' => $sumDebit,
            'total_credit' => $sumCredit,
            'is_balanced' => $sumDebit === $sumCredit,
        ];
    }

    /**
     * 2. Laporan Penghasilan Komprehensif (ISAK 335)
     */
    public function getComprehensiveIncome(int $entityId, ?string $startDate = null, ?string $endDate = null): array
    {
        $details = DB::table('journal_details as jd')
            ->join('journals as j', 'j.id', '=', 'jd.journal_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
            ->join('funds as f', 'f.id', '=', 'jd.fund_id')
            ->where('j.entity_id', $entityId)
            ->whereIn('coa.group_type', ['revenue', 'expense'])
            ->when($startDate, fn ($q) => $q->where('j.journal_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->where('j.journal_date', '<=', $endDate))
            ->select(
                'coa.code',
                'coa.name',
                'coa.group_type',
                'coa.normal_balance',
                'f.restriction_type',
                'jd.function_tag',
                DB::raw('SUM(jd.debit) as debit'),
                DB::raw('SUM(jd.credit) as credit')
            )
            ->groupBy('coa.code', 'coa.name', 'coa.group_type', 'coa.normal_balance', 'f.restriction_type', 'jd.function_tag')
            ->orderBy('coa.code')
            ->get();

        $revUnrestricted = 0;
        $revRestricted = 0;
        $releaseUnrestricted = 0; // 4-901
        $releaseRestricted = 0;   // 4-902 (pengurang)
        $expUnrestricted = 0;
        $expRestricted = 0;

        $expenseByFunction = [
            'program' => 0,
            'admin_general' => 0,
            'fundraising' => 0,
            'none' => 0,
        ];

        $items = [];

        foreach ($details as $d) {
            $debit = (int) $d->debit;
            $credit = (int) $d->credit;
            $net = ($d->normal_balance === 'credit') ? ($credit - $debit) : ($debit - $credit);

            if ($d->code === '4-901') {
                $releaseUnrestricted += $net;
            } elseif ($d->code === '4-902') {
                $releaseRestricted += $net;
            } elseif ($d->group_type === 'revenue') {
                if ($d->restriction_type === 'unrestricted') {
                    $revUnrestricted += $net;
                } else {
                    $revRestricted += $net;
                }
            } elseif ($d->group_type === 'expense') {
                if ($d->restriction_type === 'unrestricted') {
                    $expUnrestricted += $net;
                } else {
                    $expRestricted += $net;
                }
                $tag = $d->function_tag ?: 'none';
                $expenseByFunction[$tag] = ($expenseByFunction[$tag] ?? 0) + $net;
            }

            if ($net !== 0) {
                $items[] = [
                    'code' => $d->code,
                    'name' => $d->name,
                    'group_type' => $d->group_type,
                    'restriction_type' => $d->restriction_type,
                    'function_tag' => $d->function_tag,
                    'amount' => $net,
                ];
            }
        }

        $surplusUnrestricted = ($revUnrestricted + $releaseUnrestricted) - ($expUnrestricted + $expRestricted);
        $surplusRestricted = $revRestricted - $releaseRestricted;

        return [
            'items' => $items,
            'summary' => [
                'unrestricted' => [
                    'revenue' => $revUnrestricted,
                    'net_assets_released' => $releaseUnrestricted,
                    'expense' => $expUnrestricted + $expRestricted,
                    'surplus_deficit' => $surplusUnrestricted,
                ],
                'restricted' => [
                    'revenue' => $revRestricted,
                    'net_assets_released' => -$releaseRestricted,
                    'expense' => 0,
                    'surplus_deficit' => $surplusRestricted,
                ],
                'total_surplus_deficit' => $surplusUnrestricted + $surplusRestricted,
            ],
            'expense_by_function' => $expenseByFunction,
        ];
    }

    /**
     * 3. Laporan Perubahan Aset Neto
     */
    public function getNetAssetsChanges(int $entityId, ?string $startDate = null, ?string $endDate = null): array
    {
        $accounts = $this->getAccountBalances($entityId, null, $endDate);
        $baseUnrestricted = (int) ($accounts->firstWhere('code', '3-101')->balance ?? 0);
        $baseRestricted = (int) ($accounts->firstWhere('code', '3-201')->balance ?? 0);

        $priorUnrestricted = 0;
        $priorRestricted = 0;
        if ($startDate) {
            $dayBefore = Carbon::parse($startDate)->subDay()->toDateString();
            $priorAccounts = $this->getAccountBalances($entityId, null, $dayBefore);
            $baseUnrestricted = (int) ($priorAccounts->firstWhere('code', '3-101')->balance ?? 0);
            $baseRestricted = (int) ($priorAccounts->firstWhere('code', '3-201')->balance ?? 0);

            $priorIncome = $this->getComprehensiveIncome($entityId, null, $dayBefore)['summary'];
            $priorUnrestricted = $priorIncome['unrestricted']['surplus_deficit'];
            $priorRestricted = $priorIncome['restricted']['surplus_deficit'];
        }

        $initialUnrestricted = $baseUnrestricted + $priorUnrestricted;
        $initialRestricted = $baseRestricted + $priorRestricted;

        $income = $this->getComprehensiveIncome($entityId, $startDate, $endDate)['summary'];

        $endingUnrestricted = $initialUnrestricted + $income['unrestricted']['surplus_deficit'];
        $endingRestricted = $initialRestricted + $income['restricted']['surplus_deficit'];

        return [
            'unrestricted' => [
                'initial' => $initialUnrestricted,
                'revenue' => $income['unrestricted']['revenue'],
                'released' => $income['unrestricted']['net_assets_released'],
                'expense' => $income['unrestricted']['expense'],
                'change' => $income['unrestricted']['surplus_deficit'],
                'ending' => $endingUnrestricted,
            ],
            'restricted' => [
                'initial' => $initialRestricted,
                'revenue' => $income['restricted']['revenue'],
                'released' => $income['restricted']['net_assets_released'],
                'expense' => $income['restricted']['expense'],
                'change' => $income['restricted']['surplus_deficit'],
                'ending' => $endingRestricted,
            ],
            'total_initial_net_assets' => $initialUnrestricted + $initialRestricted,
            'total_change_net_assets' => $income['total_surplus_deficit'],
            'total_ending_net_assets' => $endingUnrestricted + $endingRestricted,
        ];
    }

    /**
     * 4. Laporan Posisi Keuangan (Neraca ISAK 335)
     */
    public function getFinancialPosition(int $entityId, ?string $asOfDate = null): array
    {
        $accounts = $this->getAccountBalances($entityId, null, $asOfDate);
        $netAssets = $this->getNetAssetsChanges($entityId, null, $asOfDate);

        $assets = $accounts->where('group_type', 'asset')->map(function ($a) {
            $val = ($a->normal_balance === 'debit') ? $a->balance : -$a->balance;

            return ['code' => $a->code, 'name' => $a->name, 'balance' => $val];
        })->filter(fn ($a) => $a['balance'] !== 0)->values();

        $liabilities = $accounts->where('group_type', 'liability')->map(function ($a) {
            return ['code' => $a->code, 'name' => $a->name, 'balance' => $a->balance];
        })->filter(fn ($a) => $a['balance'] !== 0)->values();

        $totalAssets = $assets->sum('balance');
        $totalLiabilities = $liabilities->sum('balance');
        $totalNetAssets = $netAssets['total_ending_net_assets'];

        return [
            'assets' => $assets,
            'total_assets' => $totalAssets,
            'liabilities' => $liabilities,
            'total_liabilities' => $totalLiabilities,
            'net_assets' => [
                'unrestricted' => $netAssets['unrestricted']['ending'],
                'restricted' => $netAssets['restricted']['ending'],
                'total' => $totalNetAssets,
            ],
            'total_liabilities_and_net_assets' => $totalLiabilities + $totalNetAssets,
            'is_balanced' => $totalAssets === ($totalLiabilities + $totalNetAssets),
        ];
    }

    /**
     * 5. Laporan Arus Kas (Aktivitas Operasi, Investasi, & Pendanaan)
     */
    public function getCashFlow(int $entityId, ?string $startDate = null, ?string $endDate = null): array
    {
        $cashAccountCodes = ['1-101', '1-111', '1-112'];

        $journalDetails = DB::table('journal_details as jd')
            ->join('journals as j', 'j.id', '=', 'jd.journal_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
            ->where('j.entity_id', $entityId)
            ->when($startDate, fn ($q) => $q->where('j.journal_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->where('j.journal_date', '<=', $endDate))
            ->select(
                'j.id as journal_id',
                'j.journal_number',
                'j.journal_date',
                'j.description',
                'coa.code',
                'coa.name',
                'coa.cash_flow_category',
                'jd.debit',
                'jd.credit'
            )
            ->orderBy('j.journal_date')
            ->orderBy('j.id')
            ->get()
            ->groupBy('journal_id');

        $activities = [
            'operating' => ['inflow' => 0, 'outflow' => 0, 'net' => 0, 'items' => []],
            'investing' => ['inflow' => 0, 'outflow' => 0, 'net' => 0, 'items' => []],
            'financing' => ['inflow' => 0, 'outflow' => 0, 'net' => 0, 'items' => []],
        ];

        $movements = [];
        $netIncrease = 0;

        foreach ($journalDetails as $lines) {
            $cashDelta = 0;
            $counterparts = [];

            foreach ($lines as $line) {
                if (in_array($line->code, $cashAccountCodes, true)) {
                    $delta = (int) $line->debit - (int) $line->credit;
                    $cashDelta += $delta;
                    $movements[] = [
                        'code' => $line->code,
                        'name' => $line->name,
                        'debit' => (int) $line->debit,
                        'credit' => (int) $line->credit,
                        'description' => $line->description,
                    ];
                } elseif (! in_array($line->code, ['4-901', '4-902'], true)) {
                    $counterparts[] = $line;
                }
            }

            if ($cashDelta === 0 || $counterparts === []) {
                continue;
            }

            $netIncrease += $cashDelta;
            $primaryCounterpart = $counterparts[0];
            $category = $primaryCounterpart->cash_flow_category ?? 'operating';
            if (! array_key_exists($category, $activities)) {
                $category = 'operating';
            }

            if ($cashDelta > 0) {
                $activities[$category]['inflow'] += $cashDelta;
            } else {
                $activities[$category]['outflow'] += abs($cashDelta);
            }
            $activities[$category]['net'] += $cashDelta;
            $activities[$category]['items'][] = [
                'journal_number' => $primaryCounterpart->journal_number,
                'journal_date' => $primaryCounterpart->journal_date,
                'account_code' => $primaryCounterpart->code,
                'account_name' => $primaryCounterpart->name,
                'description' => $primaryCounterpart->description,
                'amount' => $cashDelta,
                'direction' => $cashDelta > 0 ? 'in' : 'out',
            ];
        }

        $initialCash = 0;
        if ($startDate) {
            $prev = DB::table('journal_details as jd')
                ->join('journals as j', 'j.id', '=', 'jd.journal_id')
                ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
                ->where('j.entity_id', $entityId)
                ->whereIn('coa.code', $cashAccountCodes)
                ->where('j.journal_date', '<', $startDate)
                ->selectRaw('COALESCE(SUM(jd.debit) - SUM(jd.credit), 0) as bal')
                ->first();
            $initialCash = (int) ($prev->bal ?? 0);
        }

        return [
            'initial_cash' => $initialCash,
            'net_cash_increase' => $netIncrease,
            'ending_cash' => $initialCash + $netIncrease,
            'activities' => $activities,
            'movements' => $movements,
        ];
    }

    /**
     * 6. Catatan Atas Laporan Keuangan (CALK) & Ringkasan per Dana
     */
    public function getNotesCalk(int $entityId, ?string $startDate = null, ?string $endDate = null): array
    {
        $entity = DB::table('entities')->where('id', $entityId)->first();
        $funds = DB::table('funds')
            ->where('entity_id', $entityId)
            ->orderByDesc('is_active')
            ->orderBy('restriction_type')
            ->orderBy('name')
            ->get();

        $cashCodes = ['1-101', '1-111', '1-112'];

        $fundSummary = $funds->map(function ($f) use ($entityId, $startDate, $endDate, $cashCodes) {
            $opening = 0;
            if ($startDate) {
                $prev = DB::table('journal_details as jd')
                    ->join('journals as j', 'j.id', '=', 'jd.journal_id')
                    ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
                    ->where('j.entity_id', $entityId)
                    ->where('jd.fund_id', $f->id)
                    ->whereIn('coa.code', $cashCodes)
                    ->where('j.journal_date', '<', $startDate)
                    ->selectRaw('COALESCE(SUM(jd.debit) - SUM(jd.credit), 0) as bal')
                    ->first();
                $opening = (int) ($prev->bal ?? 0);
            }

            $in = (int) DB::table('journal_details as jd')
                ->join('journals as j', 'j.id', '=', 'jd.journal_id')
                ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
                ->where('j.entity_id', $entityId)
                ->where('jd.fund_id', $f->id)
                ->whereIn('coa.code', $cashCodes)
                ->when($startDate, fn ($q) => $q->where('j.journal_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->where('j.journal_date', '<=', $endDate))
                ->sum('jd.debit');

            $out = (int) DB::table('journal_details as jd')
                ->join('journals as j', 'j.id', '=', 'jd.journal_id')
                ->join('chart_of_accounts as coa', 'coa.id', '=', 'jd.account_id')
                ->where('j.entity_id', $entityId)
                ->where('jd.fund_id', $f->id)
                ->whereIn('coa.code', $cashCodes)
                ->when($startDate, fn ($q) => $q->where('j.journal_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->where('j.journal_date', '<=', $endDate))
                ->sum('jd.credit');

            return [
                'id' => $f->id,
                'name' => $f->name,
                'restriction_type' => $f->restriction_type,
                'purpose' => $f->purpose,
                'deadline_date' => $f->deadline_date,
                'is_active' => (bool) $f->is_active,
                'opening_balance' => $opening,
                'cash_in' => $in,
                'cash_out' => $out,
                'cash_balance' => $opening + ($in - $out),
            ];
        });

        $policyNotes = $entity->accounting_policy_notes ?? 'Laporan keuangan disajikan sesuai ISAK 335 tentang Penyajian Laporan Keuangan Entitas Berorientasi Nonlaba dengan basis akrual sederhana dan pencatatan Rupiah bulat.';
        if (is_string($policyNotes)) {
            $decoded = json_decode($policyNotes, true);
            if (is_array($decoded)) {
                $policyNotes = $decoded;
            }
        }

        return [
            'entity' => $entity,
            'accounting_policy' => $policyNotes,
            'funds_mutation' => $fundSummary,
        ];
    }
}
