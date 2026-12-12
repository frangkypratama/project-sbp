<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            RefSatuanSeeder::class,
            RefJenisBarangSeeder::class,
            PopulateJenisBarangSatuanDefaultSeeder::class,
            // Sebelumnya tidak terpanggil, sehingga instalasi baru tidak punya
            // daftar pangkat, referensi pelanggaran, dan tarif cukai.
            PangkatGolonganSeeder::class,
            RefPelanggaranSeeder::class,
            RefTarifCukaiSeeder::class,
        ]);
    }
}
