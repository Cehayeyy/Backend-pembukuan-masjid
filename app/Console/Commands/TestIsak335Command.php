<?php

namespace App\Console\Commands;

use App\Services\FinancialReportService;
use App\Services\JournalEngineService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class TestIsak335Command extends Command
{
    protected $signature = 'test:isak335';

    protected $description = 'Uji skenario end-to-end ISAK 335 (Tabel 11 & Tabel 12 Rancangan Masjid At-Taqwa 4)';

    public function handle(JournalEngineService $engine, FinancialReportService $report)
    {
        $this->info('Mereset database dan menjalankan seeder ISAK 335...');
        Artisan::call('migrate:fresh --seed');

        $entity = DB::table('entities')->first();
        $user = DB::table('users')->where('email', 'bendahara@attaqwa4.test')->first();
        $period = DB::table('periods')->where('entity_id', $entity->id)->first();

        $danaUmum = DB::table('funds')->where('entity_id', $entity->id)->where('restriction_type', 'unrestricted')->first();
        $danaRenovasi = DB::table('funds')->where('entity_id', $entity->id)->where('restriction_type', 'restricted')->first();

        $acc = fn ($code) => DB::table('chart_of_accounts')->where('entity_id', $entity->id)->where('code', $code)->first()->id;

        // Saldo Awal: Kas tunai Rp 5.000.000 & Aset Neto Tanpa Pembatasan Rp 5.000.000
        $jInit = DB::table('journals')->insertGetId([
            'entity_id' => $entity->id,
            'period_id' => $period->id,
            'journal_number' => 'INIT-2026-001',
            'journal_date' => '2026-12-01',
            'type' => 'manual',
            'description' => 'Saldo Awal Desember 2026',
            'is_reversed' => false,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('journal_details')->insert([
            ['journal_id' => $jInit, 'account_id' => $acc('1-101'), 'fund_id' => $danaUmum->id, 'function_tag' => 'none', 'debit' => 5000000, 'credit' => 0, 'memo' => 'Saldo awal kas', 'created_at' => now(), 'updated_at' => now()],
            ['journal_id' => $jInit, 'account_id' => $acc('3-101'), 'fund_id' => $danaUmum->id, 'function_tag' => 'none', 'debit' => 0, 'credit' => 5000000, 'memo' => 'Saldo awal aset neto', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 5 Transaksi Uji Tabel 11
        $engine->createTransaction(['transaction_date' => '2026-12-04', 'type' => 'receipt', 'fund_id' => $danaUmum->id, 'destination_account_id' => $acc('1-101'), 'expense_account_id' => $acc('4-101'), 'amount' => 3200000, 'description' => 'Infak kotak Jumat'], $user->id, $entity->id);
        $engine->createTransaction(['transaction_date' => '2026-12-05', 'type' => 'receipt', 'fund_id' => $danaRenovasi->id, 'destination_account_id' => $acc('1-112'), 'expense_account_id' => $acc('4-201'), 'amount' => 10000000, 'description' => 'Sumbangan donatur renovasi'], $user->id, $entity->id);
        $engine->createTransaction(['transaction_date' => '2026-12-06', 'type' => 'payment', 'fund_id' => $danaUmum->id, 'source_account_id' => $acc('1-101'), 'expense_account_id' => $acc('5-102'), 'function_tag' => 'admin_general', 'amount' => 850000, 'description' => 'Bayar listrik tunai'], $user->id, $entity->id);
        $engine->createTransaction(['transaction_date' => '2026-12-07', 'type' => 'payment', 'fund_id' => $danaRenovasi->id, 'source_account_id' => $acc('1-112'), 'expense_account_id' => $acc('5-104'), 'function_tag' => 'program', 'amount' => 4000000, 'description' => 'Pemeliharaan gedung dari dana renovasi'], $user->id, $entity->id);
        $engine->createTransaction(['transaction_date' => '2026-12-08', 'type' => 'receipt', 'fund_id' => $danaUmum->id, 'destination_account_id' => $acc('1-111'), 'expense_account_id' => $acc('2-111'), 'amount' => 7000000, 'description' => 'Titipan tabungan qurban jamaah'], $user->id, $entity->id);

        $pos = $report->getFinancialPosition($entity->id);
        $inc = $report->getComprehensiveIncome($entity->id)['summary'];

        $this->line('--------------------------------------------------');
        $this->info('HASIL VERIFIKASI LAPORAN ISAK 335 (TABEL 12):');
        $this->line('Surplus Tanpa Pembatasan : Rp '.number_format($inc['unrestricted']['surplus_deficit'], 0, ',', '.').' (Target: Rp 2.350.000)');
        $this->line('Surplus Dengan Pembatasan: Rp '.number_format($inc['restricted']['surplus_deficit'], 0, ',', '.').' (Target: Rp 6.000.000)');
        $this->line('Total Aset               : Rp '.number_format($pos['total_assets'], 0, ',', '.').' (Target: Rp 20.350.000)');
        $this->line('Total Liabilitas + Neto  : Rp '.number_format($pos['total_liabilities_and_net_assets'], 0, ',', '.').' (Target: Rp 20.350.000)');
        $this->line('Status Neraca Seimbang   : '.($pos['is_balanced'] ? 'SEIMBANG (VALID)' : 'TIDAK SEIMBANG'));
        $this->line('--------------------------------------------------');
    }
}
