<?php

namespace Tests\Feature;

use App\Enums\FundRestrictionType;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Isak335OperationsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_sequential_references_backdated_periods_reversal_and_cash_flow_activities(): void
    {
        $entity = Entity::factory()->create(['name' => 'Masjid Al-Muhajirin']);
        $bendahara = User::factory()->bendahara()->create(['entity_id' => $entity->id]);
        $ketua = User::factory()->ketua()->create(['entity_id' => $entity->id]);
        $admin = User::factory()->admin()->create(['entity_id' => $entity->id]);

        $generalFund = $entity->funds()->where('restriction_type', FundRestrictionType::Unrestricted)->firstOrFail();
        $restrictedFund = $entity->funds()->where('restriction_type', FundRestrictionType::Restricted)->firstOrFail();

        $acc = fn (string $code) => $entity->chartOfAccounts()->where('code', $code)->firstOrFail()->id;

        // Ketua & Admin tidak boleh mencatat transaksi
        Sanctum::actingAs($ketua);
        $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-10',
            'type' => 'receipt',
            'fund_id' => $generalFund->id,
            'destination_account_id' => $acc('1-101'),
            'expense_account_id' => $acc('4-101'),
            'amount' => 100000,
            'description' => 'Tes akses ketua',
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-10',
            'type' => 'receipt',
            'fund_id' => $generalFund->id,
            'destination_account_id' => $acc('1-101'),
            'expense_account_id' => $acc('4-101'),
            'amount' => 100000,
            'description' => 'Tes akses admin',
        ])->assertForbidden();

        // Bendahara cek nomor bukti berikutnya dan catat transaksi mundur
        Sanctum::actingAs($bendahara);
        $this->getJson('/api/transactions/next-reference?date=2026-11-10')
            ->assertOk()
            ->assertJsonPath('reference_number', 'TRX-20261110-0001');

        $trx1 = $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-10',
            'type' => 'receipt',
            'fund_id' => $generalFund->id,
            'destination_account_id' => $acc('1-101'),
            'expense_account_id' => $acc('4-101'),
            'amount' => 5000000,
            'description' => 'Infak Jumat Mundur',
        ])->assertCreated()
            ->assertJsonPath('data.reference_number', 'TRX-20261110-0001');

        // Transaksi kedua di tanggal sama mendapat nomor urut 0002
        $trx2 = $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-10',
            'type' => 'payment',
            'fund_id' => $generalFund->id,
            'source_account_id' => $acc('1-101'),
            'expense_account_id' => $acc('1-202'),
            'function_tag' => 'none',
            'amount' => 1500000,
            'description' => 'Beli sound system masjid',
        ])->assertCreated()
            ->assertJsonPath('data.reference_number', 'TRX-20261110-0002');

        // Pindah saldo internal tidak mengganggu total kas
        $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-11',
            'type' => 'transfer',
            'fund_id' => $generalFund->id,
            'source_account_id' => $acc('1-101'),
            'destination_account_id' => $acc('1-111'),
            'amount' => 1000000,
            'description' => 'Setor kas ke bank',
        ])->assertCreated();

        // Validasi saldo dana terikat tidak boleh melebihi saldo
        $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-12',
            'type' => 'payment',
            'fund_id' => $restrictedFund->id,
            'source_account_id' => $acc('1-112'),
            'expense_account_id' => $acc('5-104'),
            'function_tag' => 'program',
            'amount' => 500000,
            'description' => 'Renovasi melebihi saldo',
        ])->assertUnprocessable();

        // Terima & salurkan dana titipan zakat (liabilitas)
        $this->postJson('/api/transactions', [
            'transaction_date' => '2026-11-12',
            'type' => 'receipt',
            'fund_id' => $generalFund->id,
            'destination_account_id' => $acc('1-101'),
            'expense_account_id' => $acc('2-113'),
            'amount' => 2000000,
            'description' => 'Titipan Zakat Fitrah Jamaah',
        ])->assertCreated();

        // Jurnal pembalik atas transaksi pembelian inventaris tidak boleh oleh Ketua
        $trx2Id = $trx2->json('data.id');
        Sanctum::actingAs($ketua);
        $this->postJson("/api/transactions/{$trx2Id}/reverse", [
            'reason' => 'Dibatalkan ketua',
        ])->assertForbidden();

        // Jurnal pembalik oleh Bendahara + Audit log + Riwayat
        Sanctum::actingAs($bendahara);
        $this->postJson("/api/transactions/{$trx2Id}/reverse", [
            'reason' => 'Salah input nominal kuitansi',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'entity_id' => $entity->id,
            'user_id' => $bendahara->id,
            'action' => 'reverse_transaction',
            'record_id' => $trx2Id,
        ]);

        $history = $this->getJson('/api/transactions?start_date=2026-11-10&end_date=2026-11-12&search=sound')
            ->assertOk()
            ->assertJsonCount(1);
        $history->assertJsonPath('0.status', 'reversed')
            ->assertJsonPath('0.reversal_info.reason', 'Salah input nominal kuitansi')
            ->assertJsonPath('0.reversal_info.reversed_by_name', $bendahara->name);

        // Cek Laporan Arus Kas 3 aktivitas (operating + investing + financing == net_cash_increase)
        $cashFlow = $this->getJson('/api/reports/cash-flow?start_date=2026-11-01&end_date=2026-12-31')
            ->assertOk()
            ->json();

        $this->assertSame(7000000, $cashFlow['activities']['operating']['inflow']);
        $this->assertSame(0, $cashFlow['activities']['investing']['net']); // karena sudah dibalik!
        $this->assertSame(7000000, $cashFlow['net_cash_increase']);
        $this->assertSame(7000000, $cashFlow['ending_cash']);
    }

    public function test_admin_can_create_and_deactivate_funds_and_inactive_fund_blocks_transactions(): void
    {
        $entity = Entity::factory()->create();
        $admin = User::factory()->admin()->create(['entity_id' => $entity->id]);
        $bendahara = User::factory()->bendahara()->create(['entity_id' => $entity->id]);
        $bankRestricted = $entity->chartOfAccounts()->where('code', '1-112')->firstOrFail();
        $revRestricted = $entity->chartOfAccounts()->where('code', '4-201')->firstOrFail();

        Sanctum::actingAs($admin);
        $createRes = $this->postJson('/api/funds', [
            'name' => 'Panitia Ramadhan 1448H',
            'restriction_type' => 'restricted',
            'purpose' => 'Buka puasa dan santunan Ramadhan',
            'cash_account_id' => $bankRestricted->id,
        ])->assertCreated();

        $fundId = $createRes->json('data.id');

        $this->patchJson("/api/funds/{$fundId}/toggle-active")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        Sanctum::actingAs($bendahara);
        $this->postJson('/api/transactions', [
            'transaction_date' => '2026-12-06',
            'type' => 'receipt',
            'fund_id' => $fundId,
            'destination_account_id' => $bankRestricted->id,
            'expense_account_id' => $revRestricted->id,
            'amount' => 500000,
            'description' => 'Tes dana nonaktif',
        ])->assertUnprocessable();
    }
}
