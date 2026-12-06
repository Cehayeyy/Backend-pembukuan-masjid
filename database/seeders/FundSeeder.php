<?php

namespace Database\Seeders;

use App\Enums\FundRestrictionType;
use App\Models\ChartOfAccount;
use App\Models\Entity;
use App\Models\Fund;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FundSeeder extends Seeder
{
    /**
     * Default ISAK 335 funds template for mosque entities.
     *
     * @return list<array{
     *     name: string,
     *     restriction_type: FundRestrictionType,
     *     purpose: string,
     *     cash_account_code: string,
     *     is_active: bool
     * }>
     */
    public static function defaultFunds(): array
    {
        return [
            [
                'name' => 'Dana Umum',
                'restriction_type' => FundRestrictionType::Unrestricted,
                'purpose' => 'Dana operasional rutin, kegiatan dakwah, dan pengelolaan umum masjid.',
                'cash_account_code' => '1-111',
                'is_active' => true,
            ],
            [
                'name' => 'Dana Renovasi Masjid',
                'restriction_type' => FundRestrictionType::Restricted,
                'purpose' => 'Dana terikat khusus untuk renovasi, perluasan, dan pembangunan fisik masjid.',
                'cash_account_code' => '1-112',
                'is_active' => true,
            ],
        ];
    }

    /**
     * Generate the standard ISAK 335 funds for a given entity idempotently.
     */
    public static function seedForEntity(Entity $entity): void
    {
        DB::transaction(function () use ($entity): void {
            $cashAccountsByCode = ChartOfAccount::query()
                ->forEntity($entity->id)
                ->whereIn('code', ['1-111', '1-112'])
                ->pluck('id', 'code');

            foreach (self::defaultFunds() as $fund) {
                Fund::query()->firstOrCreate(
                    [
                        'entity_id' => $entity->id,
                        'name' => $fund['name'],
                    ],
                    [
                        'restriction_type' => $fund['restriction_type'],
                        'purpose' => $fund['purpose'],
                        'deadline_date' => null,
                        'cash_account_id' => $cashAccountsByCode->get($fund['cash_account_code']),
                        'is_active' => $fund['is_active'],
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
