<?php

namespace Database\Seeders;

use App\Models\Entity;
use Illuminate\Database\Seeder;

class EntitySeeder extends Seeder
{
    /**
     * Default pilot project mosque entity seed.
     */
    public function run(): void
    {
        Entity::query()->firstOrCreate(
            ['name' => 'Masjid At-Taqwa 4'],
            [
                'address' => 'Komplek Masjid At-Taqwa 4',
                'phone' => '021-0000000',
                'fiscal_year' => 2026,
                'accounting_policy_notes' => [
                    'standar_pelaporan' => 'ISAK 335 - Penyajian Laporan Keuangan Entitas Berorientasi Nonlaba',
                    'dasar_pengukuran' => 'Biaya historis dengan pembulatan Rupiah penuh (tanpa desimal)',
                    'basis_pencatatan' => 'Basis akrual dengan akuntansi dana (tanpa pembatasan dan dengan pembatasan)',
                    'kebijakan_koreksi' => 'Transaksi tidak dihapus; koreksi dilakukan melalui jurnal pembalik (reversing entry)',
                ],
            ],
        );
    }
}
