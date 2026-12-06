<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class JournalEngineService
{
    public function nextReferenceNumber(int $entityId, string $dateString): string
    {
        $date = Carbon::parse($dateString);
        $prefix = 'TRX-'.$date->format('Ymd').'-';

        $latest = DB::table('transactions')
            ->where('entity_id', $entityId)
            ->where('reference_number', 'like', $prefix.'%')
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    public function createTransaction(array $data, int $userId, int $entityId)
    {
        return DB::transaction(function () use ($data, $userId, $entityId) {
            $date = Carbon::parse($data['transaction_date']);

            // 1. Cek Periode Aktif (Auto-open jika bulan belum tercatat, tolak jika closed)
            $period = DB::table('periods')
                ->where('entity_id', $entityId)
                ->where('year', $date->year)
                ->where('month', $date->month)
                ->first();

            if (! $period) {
                $periodId = DB::table('periods')->insertGetId([
                    'entity_id' => $entityId,
                    'year' => $date->year,
                    'month' => $date->month,
                    'status' => 'open',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $period = DB::table('periods')->where('id', $periodId)->first();
            }

            if ($period->status !== 'open') {
                throw new Exception("Periode transaksi ({$date->format('Y-m')}) sudah dikunci (closed).");
            }

            $fund = DB::table('funds')
                ->where('id', $data['fund_id'])
                ->where('entity_id', $entityId)
                ->first();

            if (! $fund) {
                throw new Exception('Dana tidak valid.');
            }

            if (! $fund->is_active) {
                throw new Exception("Kantong dana '{$fund->name}' sedang nonaktif dan tidak dapat digunakan untuk transaksi baru.");
            }

            $amount = (int) $data['amount'];

            // 2. Validasi Saldo Dana Terikat jika Pengeluaran
            if ($data['type'] === 'payment' && $fund->restriction_type === 'restricted') {
                $currentBalance = $this->getFundBalance($fund->id, $entityId);
                if ($amount > $currentBalance && empty($data['supervisor_override'])) {
                    throw new Exception("Saldo dana terikat '{$fund->name}' tidak mencukupi (Sisa: Rp ".number_format($currentBalance, 0, ',', '.').').');
                }
            }

            // 3. Simpan Header Transaksi dengan Nomor Bukti Berurutan
            $refNumber = $this->nextReferenceNumber($entityId, $date->toDateString());
            $transactionId = DB::table('transactions')->insertGetId([
                'entity_id' => $entityId,
                'period_id' => $period->id,
                'transaction_date' => $date->toDateString(),
                'reference_number' => $refNumber,
                'type' => $data['type'],
                'fund_id' => $fund->id,
                'party_id' => $data['party_id'] ?? null,
                'source_account_id' => $data['source_account_id'] ?? null,
                'destination_account_id' => $data['destination_account_id'] ?? null,
                'expense_account_id' => $data['expense_account_id'] ?? null,
                'function_tag' => $data['function_tag'] ?? 'none',
                'amount' => $amount,
                'description' => $data['description'],
                'status' => 'approved',
                'created_by' => $userId,
                'approved_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 4. Buat Jurnal Otomatis
            $journalNumber = 'JRN-'.$date->format('Ymd').'-'.str_pad((string) $transactionId, 5, '0', STR_PAD_LEFT);
            $journalId = DB::table('journals')->insertGetId([
                'entity_id' => $entityId,
                'period_id' => $period->id,
                'transaction_id' => $transactionId,
                'journal_number' => $journalNumber,
                'journal_date' => $date->toDateString(),
                'type' => 'auto',
                'description' => $data['description'],
                'is_reversed' => false,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($data['type'] === 'receipt') {
                // Debit Kas/Bank, Kredit Pendapatan/Liabilitas
                $this->insertDetail($journalId, $data['destination_account_id'], $fund->id, 'none', $amount, 0, $data['description']);
                $this->insertDetail($journalId, $data['expense_account_id'], $fund->id, 'none', 0, $amount, $data['description']);
            } elseif ($data['type'] === 'payment') {
                // Debit Beban/Aset/Liabilitas, Kredit Kas/Bank
                $expenseAccount = DB::table('chart_of_accounts')->where('id', $data['expense_account_id'])->first();
                $funcTag = ($expenseAccount && $expenseAccount->group_type === 'expense')
                    ? ($data['function_tag'] ?? 'admin_general')
                    : 'none';
                $this->insertDetail($journalId, $data['expense_account_id'], $fund->id, $funcTag, $amount, 0, $data['description']);
                $this->insertDetail($journalId, $data['source_account_id'], $fund->id, 'none', 0, $amount, $data['description']);

                // Otomatisasi Reklasifikasi ISAK 335 jika Dana Terikat dipakai untuk Beban
                if ($fund->restriction_type === 'restricted' && $expenseAccount && $expenseAccount->group_type === 'expense') {
                    $accKeluar = DB::table('chart_of_accounts')->where('entity_id', $entityId)->where('code', '4-902')->first();
                    $accMasuk = DB::table('chart_of_accounts')->where('entity_id', $entityId)->where('code', '4-901')->first();
                    $generalFund = DB::table('funds')->where('entity_id', $entityId)->where('restriction_type', 'unrestricted')->first();

                    if ($accKeluar && $accMasuk && $generalFund) {
                        $this->insertDetail($journalId, $accKeluar->id, $fund->id, 'none', $amount, 0, 'Reklasifikasi pembebasan pembatasan');
                        $this->insertDetail($journalId, $accMasuk->id, $generalFund->id, 'none', 0, $amount, 'Reklasifikasi pembebasan pembatasan');
                    }
                }
            } elseif ($data['type'] === 'transfer') {
                // Pindah Kas/Bank
                $this->insertDetail($journalId, $data['destination_account_id'], $fund->id, 'none', $amount, 0, $data['description']);
                $this->insertDetail($journalId, $data['source_account_id'], $fund->id, 'none', 0, $amount, $data['description']);
            }

            // 5. Catat Audit Log
            DB::table('audit_logs')->insert([
                'entity_id' => $entityId,
                'user_id' => $userId,
                'action' => 'create_transaction',
                'table_name' => 'transactions',
                'record_id' => $transactionId,
                'new_values' => json_encode(array_merge($data, ['reference_number' => $refNumber])),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('transactions')->where('id', $transactionId)->first();
        });
    }

    public function reverseTransaction(int $transactionId, int $userId, int $entityId, string $reason = 'Koreksi transaksi')
    {
        return DB::transaction(function () use ($transactionId, $userId, $entityId, $reason) {
            $trx = DB::table('transactions')->where('id', $transactionId)->where('entity_id', $entityId)->first();
            if (! $trx || $trx->status === 'reversed') {
                throw new Exception('Transaksi tidak ditemukan atau sudah pernah dibalik.');
            }

            $oldJournal = DB::table('journals')
                ->where('transaction_id', $trx->id)
                ->where('type', '!=', 'reversing')
                ->first();
            $oldDetails = DB::table('journal_details')->where('journal_id', $oldJournal->id)->get();

            $activePeriod = DB::table('periods')
                ->where('entity_id', $entityId)
                ->where('status', 'open')
                ->orderByDesc('id')
                ->first();

            if (! $activePeriod) {
                $now = now();
                $existingCurrent = DB::table('periods')
                    ->where('entity_id', $entityId)
                    ->where('year', $now->year)
                    ->where('month', $now->month)
                    ->first();

                if ($existingCurrent) {
                    throw new Exception('Tidak ada periode terbuka untuk membuat jurnal pembalik.');
                }

                $periodId = DB::table('periods')->insertGetId([
                    'entity_id' => $entityId,
                    'year' => $now->year,
                    'month' => $now->month,
                    'status' => 'open',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $activePeriod = DB::table('periods')->where('id', $periodId)->first();
            }

            $revJournalNumber = 'REV-'.now()->format('Ymd').'-'.str_pad((string) $trx->id, 5, '0', STR_PAD_LEFT);
            $revJournalId = DB::table('journals')->insertGetId([
                'entity_id' => $entityId,
                'period_id' => $activePeriod->id,
                'transaction_id' => $trx->id,
                'journal_number' => $revJournalNumber,
                'journal_date' => now()->toDateString(),
                'type' => 'reversing',
                'description' => "Jurnal Pembalik ({$oldJournal->journal_number}): {$reason}",
                'is_reversed' => false,
                'reversed_journal_id' => $oldJournal->id,
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($oldDetails as $detail) {
                $this->insertDetail($revJournalId, $detail->account_id, $detail->fund_id, $detail->function_tag, $detail->credit, $detail->debit, 'Pembalik: '.$detail->memo);
            }

            DB::table('transactions')->where('id', $trx->id)->update(['status' => 'reversed', 'updated_at' => now()]);
            DB::table('journals')->where('id', $oldJournal->id)->update(['is_reversed' => true, 'updated_at' => now()]);

            DB::table('audit_logs')->insert([
                'entity_id' => $entityId,
                'user_id' => $userId,
                'action' => 'reverse_transaction',
                'table_name' => 'transactions',
                'record_id' => $trx->id,
                'old_values' => json_encode(['status' => $trx->status]),
                'new_values' => json_encode([
                    'status' => 'reversed',
                    'reason' => $reason,
                    'reversing_journal_id' => $revJournalId,
                    'reversing_journal_number' => $revJournalNumber,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $revJournalId;
        });
    }

    private function insertDetail(int $journalId, int $accountId, int $fundId, string $functionTag, int $debit, int $credit, ?string $memo)
    {
        DB::table('journal_details')->insert([
            'journal_id' => $journalId,
            'account_id' => $accountId,
            'fund_id' => $fundId,
            'function_tag' => $functionTag,
            'debit' => $debit,
            'credit' => $credit,
            'memo' => $memo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function getFundBalance(int $fundId, int $entityId): int
    {
        $totals = DB::table('journal_details')
            ->join('journals', 'journals.id', '=', 'journal_details.journal_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'journal_details.account_id')
            ->where('journals.entity_id', $entityId)
            ->where('journal_details.fund_id', $fundId)
            ->whereIn('chart_of_accounts.group_type', ['revenue', 'expense', 'net_asset'])
            ->selectRaw('SUM(credit) - SUM(debit) as balance')
            ->first();

        return (int) ($totals->balance ?? 0);
    }
}
