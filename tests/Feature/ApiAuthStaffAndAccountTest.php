<?php

namespace Tests\Feature;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\NormalBalance;
use App\Enums\RestrictionClass;
use App\Enums\UserRole;
use App\Models\ChartOfAccount;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthStaffAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_entity_creates_entity_bendahara_coa_funds_and_returns_token(): void
    {
        $response = $this->postJson('/api/register-entity', [
            'entity_name' => 'Masjid At-Taqwa 4',
            'entity_address' => 'Jl. Pendidikan No. 4',
            'entity_phone' => '021-5550199',
            'fiscal_year' => 2026,
            'name' => 'H. Ahmad Fauzi',
            'email' => 'bendahara@attaqwa4.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'token',
                'token_type',
                'user' => [
                    'id',
                    'entity_id',
                    'name',
                    'email',
                    'role',
                    'is_active',
                    'entity' => ['id', 'name', 'address', 'phone', 'fiscal_year'],
                ],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', UserRole::Bendahara->value)
            ->assertJsonPath('user.entity.name', 'Masjid At-Taqwa 4');

        $entity = Entity::query()->where('name', 'Masjid At-Taqwa 4')->firstOrFail();

        $this->assertSame(count(ChartOfAccountSeeder::defaultAccounts()), $entity->chartOfAccounts()->count());
        $this->assertSame(2, $entity->funds()->count());
        $this->assertDatabaseHas('users', [
            'email' => 'bendahara@attaqwa4.test',
            'entity_id' => $entity->id,
            'role' => UserRole::Bendahara->value,
            'is_active' => true,
        ]);
    }

    public function test_login_blocks_inactive_users_and_logout_revokes_sanctum_token(): void
    {
        $entity = Entity::factory()->create(['name' => 'Masjid Al-Falah']);
        $inactiveUser = User::factory()->pembaca()->inactive()->create([
            'entity_id' => $entity->id,
            'email' => 'nonaktif@alfalah.test',
            'password' => 'secret123',
        ]);
        $activeUser = User::factory()->ketua()->create([
            'entity_id' => $entity->id,
            'email' => 'ketua@alfalah.test',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/login', [
            'email' => $inactiveUser->email,
            'password' => 'secret123',
        ])->assertForbidden();

        $loginResponse = $this->postJson('/api/login', [
            'email' => $activeUser->email,
            'password' => 'secret123',
            'device_name' => 'postman-test',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('user.role', UserRole::Ketua->value)
            ->assertJsonPath('user.entity.name', 'Masjid Al-Falah');

        $token = $loginResponse->json('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_manage_entity_users_with_tenant_isolation(): void
    {
        $entityA = Entity::factory()->create();
        $adminA = User::factory()->admin()->create(['entity_id' => $entityA->id]);

        $entityB = Entity::factory()->create();
        $userB = User::factory()->pengawas()->create(['entity_id' => $entityB->id]);

        Sanctum::actingAs($adminA);

        $createResponse = $this->postJson('/api/staff', [
            'name' => 'Ustadz Hasan',
            'email' => 'pengawas@masjida.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => UserRole::Pengawas->value,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.entity_id', $entityA->id)
            ->assertJsonPath('data.role', UserRole::Pengawas->value);

        $createdUserId = $createResponse->json('data.id');

        $this->getJson('/api/staff')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'pengawas@masjida.test');

        $this->putJson("/api/staff/{$createdUserId}", [
            'role' => UserRole::Ketua->value,
        ])->assertOk()
            ->assertJsonPath('data.role', UserRole::Ketua->value);

        $this->patchJson("/api/staff/{$createdUserId}/toggle-active")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/staff/{$userB->id}")->assertNotFound();

        $this->deleteJson("/api/staff/{$createdUserId}")
            ->assertOk()
            ->assertJsonPath('message', 'Akun pengguna berhasil dihapus.');
    }

    public function test_non_admin_roles_cannot_mutate_users_funds_or_coa(): void
    {
        $entity = Entity::factory()->create();
        $bendahara = User::factory()->bendahara()->create(['entity_id' => $entity->id]);
        $ketua = User::factory()->ketua()->create(['entity_id' => $entity->id]);
        $account = $entity->chartOfAccounts()->firstOrFail();
        $fund = $entity->funds()->firstOrFail();

        foreach ([$bendahara, $ketua] as $user) {
            Sanctum::actingAs($user);

            $this->getJson('/api/staff')->assertForbidden();
            $this->getJson('/api/accounts?group_type=asset')->assertOk();
            $this->getJson('/api/funds')->assertOk();

            $this->postJson('/api/accounts', [
                'code' => '1-199',
                'name' => 'Kas Panitia Ramadhan',
                'group_type' => AccountGroupType::Asset->value,
                'normal_balance' => NormalBalance::Debit->value,
            ])->assertForbidden();

            $this->putJson("/api/accounts/{$account->id}", [
                'name' => 'Renamed',
            ])->assertForbidden();

            $this->deleteJson("/api/accounts/{$account->id}")->assertForbidden();

            $this->postJson('/api/funds', [
                'name' => 'Dana Ramadhan',
                'restriction_type' => 'restricted',
                'cash_account_id' => $account->id,
            ])->assertForbidden();

            $this->patchJson("/api/funds/{$fund->id}/toggle-active")->assertForbidden();
        }
    }

    public function test_admin_can_filter_create_update_and_delete_custom_coa_while_protecting_defaults(): void
    {
        $entity = Entity::factory()->create();
        $admin = User::factory()->admin()->create(['entity_id' => $entity->id]);

        Sanctum::actingAs($admin);

        $netAssetCount = $entity->chartOfAccounts()
            ->where('group_type', AccountGroupType::NetAsset)
            ->count();

        $this->getJson('/api/accounts?group_type=net_asset')
            ->assertOk()
            ->assertJsonCount($netAssetCount, 'data');

        $storeResponse = $this->postJson('/api/accounts', [
            'code' => '1-113',
            'name' => 'Bank Syariah Indonesia - Zakat',
            'group_type' => AccountGroupType::Asset->value,
            'normal_balance' => NormalBalance::Debit->value,
            'restriction_class' => RestrictionClass::Restricted->value,
            'cash_flow_category' => CashFlowCategory::Operating->value,
        ]);

        $storeResponse->assertCreated()
            ->assertJsonPath('data.code', '1-113')
            ->assertJsonPath('data.is_system_default', false);

        $customId = $storeResponse->json('data.id');

        $this->putJson("/api/accounts/{$customId}", [
            'name' => 'BSI Rekening Dana Terikat',
        ])->assertOk()
            ->assertJsonPath('data.name', 'BSI Rekening Dana Terikat');

        $systemDefault = ChartOfAccount::query()
            ->forEntity($entity->id)
            ->where('is_system_default', true)
            ->firstOrFail();

        $this->deleteJson("/api/accounts/{$systemDefault->id}")->assertUnprocessable();
        $this->deleteJson("/api/accounts/{$customId}")->assertOk();
    }
}
