<?php

namespace Database\Seeders;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\NormalBalance;
use App\Enums\RestrictionClass;
use App\Models\ChartOfAccount;
use App\Models\Entity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartOfAccountSeeder extends Seeder
{
    /**
     * Standard ISAK 335 Chart of Accounts template for mosque entities.
     *
     * @return list<array{
     *     code: string,
     *     name: string,
     *     group_type: AccountGroupType,
     *     normal_balance: NormalBalance,
     *     restriction_class: RestrictionClass,
     *     cash_flow_category: CashFlowCategory,
     *     is_system_default: bool,
     *     is_active: bool
     * }>
     */
    public static function defaultAccounts(): array
    {
        return [
            // 1. Assets (Aset)
            [
                'code' => '1-101',
                'name' => 'Kas tunai',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '1-111',
                'name' => 'Bank, rekening operasional',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '1-112',
                'name' => 'Bank, rekening dana terikat',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '1-121',
                'name' => 'Piutang usaha dan sewa',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '1-201',
                'name' => 'Tanah dan bangunan',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Investing,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '1-202',
                'name' => 'Inventaris dan perlengkapan',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Investing,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '1-209',
                'name' => 'Akumulasi penyusutan',
                'group_type' => AccountGroupType::Asset,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::None,
                'is_system_default' => true,
                'is_active' => true,
            ],

            // 2. Liabilities (Liabilitas)
            [
                'code' => '2-101',
                'name' => 'Utang usaha',
                'group_type' => AccountGroupType::Liability,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::None,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '2-102',
                'name' => 'Beban akrual (honor, listrik)',
                'group_type' => AccountGroupType::Liability,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::None,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '2-111',
                'name' => 'Dana titipan qurban',
                'group_type' => AccountGroupType::Liability,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::None,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '2-112',
                'name' => 'Dana titipan lainnya',
                'group_type' => AccountGroupType::Liability,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::None,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '2-113',
                'name' => 'Dana titipan zakat fitrah/mal',
                'group_type' => AccountGroupType::Liability,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::None,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],

            // 3. Net Assets (Aset Neto - ISAK 335)
            [
                'code' => '3-101',
                'name' => 'Aset neto tanpa pembatasan',
                'group_type' => AccountGroupType::NetAsset,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::None,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '3-201',
                'name' => 'Aset neto dengan pembatasan',
                'group_type' => AccountGroupType::NetAsset,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Restricted,
                'cash_flow_category' => CashFlowCategory::None,
                'is_system_default' => true,
                'is_active' => true,
            ],

            // 4. Revenues (Penghasilan / Penerimaan)
            [
                'code' => '4-101',
                'name' => 'Infak kotak Jumat',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '4-102',
                'name' => 'Infak dan sedekah umum',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '4-103',
                'name' => 'Sewa aula dan fasilitas',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '4-104',
                'name' => 'Jasa giro atau bagi hasil bank',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '4-201',
                'name' => 'Sumbangan terikat',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Restricted,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '4-901',
                'name' => 'Pembebasan pembatasan (masuk)',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Credit,
                'restriction_class' => RestrictionClass::Unrestricted,
                'cash_flow_category' => CashFlowCategory::None,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '4-902',
                'name' => 'Pembebasan pembatasan (keluar)',
                'group_type' => AccountGroupType::Revenue,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::Restricted,
                'cash_flow_category' => CashFlowCategory::None,
                'is_system_default' => true,
                'is_active' => true,
            ],

            // 5. Expenses (Beban)
            [
                'code' => '5-101',
                'name' => 'Honor imam, muazin, dan marbot',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-102',
                'name' => 'Listrik, air, dan internet',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-103',
                'name' => 'Kebersihan dan perlengkapan',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-104',
                'name' => 'Pemeliharaan gedung',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-105',
                'name' => 'Kegiatan keagamaan dan pendidikan',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-106',
                'name' => 'Kegiatan sosial',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-107',
                'name' => 'Administrasi umum',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-108',
                'name' => 'Penyusutan',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::None,
                'is_system_default' => true,
                'is_active' => true,
            ],
            [
                'code' => '5-109',
                'name' => 'Beban bank',
                'group_type' => AccountGroupType::Expense,
                'normal_balance' => NormalBalance::Debit,
                'restriction_class' => RestrictionClass::FollowFund,
                'cash_flow_category' => CashFlowCategory::Operating,
                'is_system_default' => true,
                'is_active' => true,
            ],
        ];
    }

    /**
     * Generate the standard ISAK 335 Chart of Accounts for a given entity idempotently.
     */
    public static function seedForEntity(Entity $entity): void
    {
        DB::transaction(function () use ($entity): void {
            foreach (self::defaultAccounts() as $account) {
                ChartOfAccount::query()->firstOrCreate(
                    [
                        'entity_id' => $entity->id,
                        'code' => $account['code'],
                    ],
                    [
                        'name' => $account['name'],
                        'group_type' => $account['group_type'],
                        'normal_balance' => $account['normal_balance'],
                        'restriction_class' => $account['restriction_class'],
                        'cash_flow_category' => $account['cash_flow_category'],
                        'is_system_default' => $account['is_system_default'],
                        'is_active' => $account['is_active'],
                    ],
                );
            }
        });
    }

    /**
     * Run the database seeds.
     */
    public function run(?Entity $entity = null): void
    {
        if ($entity !== null) {
            self::seedForEntity($entity);

            return;
        }

        foreach (Entity::query()->cursor() as $existingEntity) {
            self::seedForEntity($existingEntity);
        }
    }
}
