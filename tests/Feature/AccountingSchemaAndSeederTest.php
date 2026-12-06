<?php

namespace Tests\Feature;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\FunctionTag;
use App\Enums\FundRestrictionType;
use App\Enums\JournalType;
use App\Enums\NormalBalance;
use App\Enums\PeriodStatus;
use App\Enums\RestrictionClass;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Entity;
use App\Models\Journal;
use App\Models\Party;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\ChartOfAccountSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FundSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountingSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_isak_335_tables_and_columns_exist_without_soft_deletes_on_transactions_or_journals(): void
    {
        $this->assertTrue(Schema::hasColumns('entities', [
            'id', 'name', 'address', 'phone', 'fiscal_year', 'accounting_policy_notes', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('periods', [
            'id', 'entity_id', 'year', 'month', 'status', 'closed_at', 'closed_by', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'entity_id', 'name', 'email', 'password', 'role', 'is_active', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('funds', [
            'id', 'entity_id', 'name', 'restriction_type', 'purpose', 'deadline_date', 'cash_account_id', 'is_active', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('parties', [
            'id', 'entity_id', 'type', 'name', 'phone', 'address', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('chart_of_accounts', [
            'id', 'entity_id', 'code', 'name', 'group_type', 'normal_balance', 'restriction_class', 'cash_flow_category', 'is_system_default', 'is_active', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('transactions', [
            'id', 'entity_id', 'period_id', 'transaction_date', 'reference_number', 'type', 'fund_id', 'party_id',
            'source_account_id', 'destination_account_id', 'expense_account_id', 'function_tag', 'amount',
            'description', 'attachment_path', 'status', 'created_by', 'approved_by', 'created_at', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('transactions', 'deleted_at'));

        $this->assertTrue(Schema::hasColumns('journals', [
            'id', 'entity_id', 'period_id', 'transaction_id', 'journal_number', 'journal_date', 'type',
            'description', 'is_reversed', 'reversed_journal_id', 'created_by', 'created_at', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('journals', 'deleted_at'));

        $this->assertTrue(Schema::hasColumns('journal_details', [
            'id', 'journal_id', 'account_id', 'fund_id', 'function_tag', 'debit', 'credit', 'memo', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('audit_logs', [
            'id', 'entity_id', 'user_id', 'action', 'table_name', 'record_id', 'old_values', 'new_values', 'created_at', 'updated_at',
        ]));
    }

    public function test_creating_an_entity_automatically_seeds_isak_335_coa_and_funds(): void
    {
        $entity = Entity::factory()->create(['name' => 'Masjid Al-Ikhlas']);

        $expectedCoaCount = count(ChartOfAccountSeeder::defaultAccounts());
        $this->assertSame(30, $expectedCoaCount);
        $this->assertSame($expectedCoaCount, $entity->chartOfAccounts()->count());
        $this->assertSame(2, $entity->funds()->count());

        $this->assertDatabaseHas('chart_of_accounts', [
            'entity_id' => $entity->id,
            'code' => '1-101',
            'name' => 'Kas tunai',
            'group_type' => AccountGroupType::Asset->value,
            'normal_balance' => NormalBalance::Debit->value,
            'restriction_class' => RestrictionClass::FollowFund->value,
            'cash_flow_category' => CashFlowCategory::Operating->value,
            'is_system_default' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('chart_of_accounts', [
            'entity_id' => $entity->id,
            'code' => '3-101',
            'name' => 'Aset neto tanpa pembatasan',
            'group_type' => AccountGroupType::NetAsset->value,
            'normal_balance' => NormalBalance::Credit->value,
            'restriction_class' => RestrictionClass::Unrestricted->value,
            'cash_flow_category' => CashFlowCategory::None->value,
        ]);

        $this->assertDatabaseHas('chart_of_accounts', [
            'entity_id' => $entity->id,
            'code' => '4-902',
            'name' => 'Pembebasan pembatasan (keluar)',
            'group_type' => AccountGroupType::Revenue->value,
            'normal_balance' => NormalBalance::Debit->value,
            'restriction_class' => RestrictionClass::Restricted->value,
            'cash_flow_category' => CashFlowCategory::None->value,
        ]);

        $this->assertDatabaseHas('funds', [
            'entity_id' => $entity->id,
            'name' => 'Dana Umum',
            'restriction_type' => FundRestrictionType::Unrestricted->value,
        ]);

        $this->assertDatabaseHas('funds', [
            'entity_id' => $entity->id,
            'name' => 'Dana Renovasi Masjid',
            'restriction_type' => FundRestrictionType::Restricted->value,
        ]);

        // Re-running seeders for the same entity must remain idempotent.
        ChartOfAccountSeeder::seedForEntity($entity);
        FundSeeder::seedForEntity($entity);
        $this->assertSame($expectedCoaCount, $entity->chartOfAccounts()->count());
        $this->assertSame(2, $entity->funds()->count());
    }

    public function test_database_seeder_populates_masjid_at_taqwa_4_pilot_project(): void
    {
        $this->seed(DatabaseSeeder::class);

        $entity = Entity::query()->where('name', 'Masjid At-Taqwa 4')->firstOrFail();

        $this->assertSame(5, $entity->users()->count());
        $this->assertSame(30, $entity->chartOfAccounts()->count());
        $this->assertSame(2, $entity->funds()->count());
        $this->assertSame(1, $entity->periods()->where('status', PeriodStatus::Open)->count());

        $generalFund = $entity->funds()->where('name', 'Dana Umum')->firstOrFail();
        $this->assertSame('1-111', $generalFund->cashAccount?->code);

        $renovationFund = $entity->funds()->where('name', 'Dana Renovasi Masjid')->firstOrFail();
        $this->assertSame('1-112', $renovationFund->cashAccount?->code);
    }

    public function test_transaction_journal_reversal_and_audit_log_relationships_with_bigint_amounts(): void
    {
        $entity = Entity::factory()->create(['name' => 'Masjid At-Taqwa 4']);
        $bendahara = User::factory()->bendahara()->create(['entity_id' => $entity->id]);
        $ketua = User::factory()->ketua()->create(['entity_id' => $entity->id]);
        $period = Period::factory()->create(['entity_id' => $entity->id, 'year' => 2026, 'month' => 12]);
        $donor = Party::factory()->create(['entity_id' => $entity->id]);

        $generalFund = $entity->funds()->where('name', 'Dana Umum')->firstOrFail();
        $cashAccount = $entity->chartOfAccounts()->where('code', '1-101')->firstOrFail();
        $infakJumatAccount = $entity->chartOfAccounts()->where('code', '4-101')->firstOrFail();

        $result = DB::transaction(function () use (
            $entity,
            $bendahara,
            $ketua,
            $period,
            $donor,
            $generalFund,
            $cashAccount,
            $infakJumatAccount
        ): array {
            $transaction = Transaction::query()->create([
                'entity_id' => $entity->id,
                'period_id' => $period->id,
                'transaction_date' => '2026-12-04',
                'reference_number' => 'TRX-2026-0001',
                'type' => TransactionType::Receipt,
                'fund_id' => $generalFund->id,
                'party_id' => $donor->id,
                'source_account_id' => $infakJumatAccount->id,
                'destination_account_id' => $cashAccount->id,
                'function_tag' => FunctionTag::Fundraising,
                'amount' => 2500000,
                'description' => 'Penerimaan infak kotak Jumat pekan 1',
                'status' => TransactionStatus::Approved,
                'created_by' => $bendahara->id,
                'approved_by' => $ketua->id,
            ]);

            $originalJournal = Journal::query()->create([
                'entity_id' => $entity->id,
                'period_id' => $period->id,
                'transaction_id' => $transaction->id,
                'journal_number' => 'JRN-2026-0001',
                'journal_date' => '2026-12-04',
                'type' => JournalType::Auto,
                'description' => $transaction->description,
                'is_reversed' => true,
                'created_by' => $bendahara->id,
            ]);

            $originalJournal->details()->createMany([
                [
                    'account_id' => $cashAccount->id,
                    'fund_id' => $generalFund->id,
                    'function_tag' => FunctionTag::None,
                    'debit' => 2500000,
                    'credit' => 0,
                    'memo' => 'Kas masuk infak Jumat',
                ],
                [
                    'account_id' => $infakJumatAccount->id,
                    'fund_id' => $generalFund->id,
                    'function_tag' => FunctionTag::Fundraising,
                    'debit' => 0,
                    'credit' => 2500000,
                    'memo' => 'Pendapatan infak kotak Jumat',
                ],
            ]);

            $reversingJournal = Journal::query()->create([
                'entity_id' => $entity->id,
                'period_id' => $period->id,
                'transaction_id' => $transaction->id,
                'journal_number' => 'REV-2026-0001',
                'journal_date' => '2026-12-04',
                'type' => JournalType::Reversing,
                'description' => 'Koreksi pencatatan infak Jumat',
                'is_reversed' => false,
                'reversed_journal_id' => $originalJournal->id,
                'created_by' => $bendahara->id,
            ]);

            $auditLog = AuditLog::query()->create([
                'entity_id' => $entity->id,
                'user_id' => $bendahara->id,
                'action' => 'reversed',
                'table_name' => 'journals',
                'record_id' => $originalJournal->id,
                'old_values' => ['is_reversed' => false],
                'new_values' => ['is_reversed' => true, 'reversing_journal_id' => $reversingJournal->id],
            ]);

            return compact('transaction', 'originalJournal', 'reversingJournal', 'auditLog');
        });

        /** @var Transaction $transaction */
        $transaction = $result['transaction']->fresh(['entity', 'period', 'fund', 'party', 'creator', 'approver', 'journals']);
        /** @var Journal $originalJournal */
        $originalJournal = $result['originalJournal']->fresh(['details', 'reversingJournals']);
        /** @var Journal $reversingJournal */
        $reversingJournal = $result['reversingJournal']->fresh(['reversedJournal']);

        $this->assertSame(2500000, $transaction->amount);
        $this->assertSame($ketua->id, $transaction->approver->id);
        $this->assertCount(2, $transaction->journals);
        $this->assertTrue($originalJournal->isBalanced());
        $this->assertTrue($originalJournal->is_reversed);
        $this->assertSame($originalJournal->id, $reversingJournal->reversedJournal->id);
        $this->assertSame(1, $originalJournal->reversingJournals()->count());
        $this->assertSame(1, $entity->auditLogs()->count());
    }

    public function test_unique_coa_code_is_enforced_per_entity_only(): void
    {
        $entityA = Entity::factory()->create();
        $entityB = Entity::factory()->create();

        $this->assertSame(1, ChartOfAccount::query()->forEntity($entityA->id)->where('code', '1-101')->count());
        $this->assertSame(1, ChartOfAccount::query()->forEntity($entityB->id)->where('code', '1-101')->count());

        $this->expectException(QueryException::class);

        ChartOfAccount::query()->create([
            'entity_id' => $entityA->id,
            'code' => '1-101',
            'name' => 'Duplikat Kas',
            'group_type' => AccountGroupType::Asset,
            'normal_balance' => NormalBalance::Debit,
            'restriction_class' => RestrictionClass::FollowFund,
            'cash_flow_category' => CashFlowCategory::Operating,
        ]);
    }
}
