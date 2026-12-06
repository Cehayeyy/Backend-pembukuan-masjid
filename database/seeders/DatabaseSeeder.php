<?php

namespace Database\Seeders;

use App\Enums\PeriodStatus;
use App\Enums\UserRole;
use App\Models\Entity;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            EntitySeeder::class,
            ChartOfAccountSeeder::class,
            FundSeeder::class,
        ]);

        $entity = Entity::query()->where('name', 'Masjid At-Taqwa 4')->firstOrFail();

        Period::query()->firstOrCreate(
            [
                'entity_id' => $entity->id,
                'year' => 2026,
                'month' => 12,
            ],
            [
                'status' => PeriodStatus::Open,
            ],
        );

        $users = [
            [
                'email' => 'admin@attaqwa4.test',
                'name' => 'Admin Masjid At-Taqwa 4',
                'role' => UserRole::Admin,
            ],
            [
                'email' => 'bendahara@attaqwa4.test',
                'name' => 'Bendahara Masjid At-Taqwa 4',
                'role' => UserRole::Bendahara,
            ],
            [
                'email' => 'ketua@attaqwa4.test',
                'name' => 'Ketua DKM At-Taqwa 4',
                'role' => UserRole::Ketua,
            ],
            [
                'email' => 'pengawas@attaqwa4.test',
                'name' => 'Pengawas Keuangan At-Taqwa 4',
                'role' => UserRole::Pengawas,
            ],
            [
                'email' => 'pembaca@attaqwa4.test',
                'name' => 'Jamaah / Pembaca At-Taqwa 4',
                'role' => UserRole::Pembaca,
            ],
        ];

        foreach ($users as $userData) {
            User::query()->firstOrCreate(
                ['email' => $userData['email']],
                [
                    'entity_id' => $entity->id,
                    'name' => $userData['name'],
                    'password' => 'password',
                    'role' => $userData['role'],
                    'is_active' => true,
                ],
            );
        }
    }
}
