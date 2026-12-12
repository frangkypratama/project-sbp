<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Referensi Kota/Kabupaten → Kecamatan untuk dropdown lokasi penindakan di form SBP.
 * Sebelumnya daftar ini tertulis langsung di LokasiController (khusus wilayah
 * Banda Aceh), sehingga kantor lain tidak bisa memakai wilayahnya sendiri.
 * Isi awal = data lama, jadi instalasi yang sudah berjalan tidak berubah.
 */
return new class extends Migration
{
    private const DATA_AWAL = [
        'Banda Aceh' => ['Baiturrahman', 'Banda Raya', 'Jaya Baru', 'Kuta Alam', 'Kuta Raja', 'Lueng Bata', 'Meuraxa', 'Syiah Kuala', 'Ulee Kareng'],
        'Aceh Besar' => ['Baitussalam', 'Blang Bintang', 'Darul Imarah', 'Darul Kamal', 'Darussalam', 'Indrapuri', 'Ingin Jaya', 'Jantho', 'Krueng Barona Jaya', 'Kuta Baro', 'Kuta Cot Glie', 'Kuta Malaka', 'Lembah Seulawah', 'Leupung', 'Lhoknga', 'Lhoong', 'Mesjid Raya', 'Montasik', 'Peukan Bada', 'Pulo Aceh', 'Seulimeum', 'Suka Makmur', 'Simpang Tiga'],
        'Pidie' => ['Batee', 'Delima', 'Geumpang', 'Glumpang Baro', 'Glumpang Tiga', 'Grong Grong', 'Indrajaya', 'Kembang Tanjong', 'Keumala', 'Kota Sigli', 'Mane', 'Mila', 'Muara Tiga', 'Mutiara', 'Mutiara Timur', 'Padang Tiji', 'Peukan Baro', 'Pidie', 'Sakti', 'Simpang Tiga', 'Tanggse', 'Tiro', 'Geulumpang Tiga'],
        'Pidie Jaya' => ['Bandar Baru', 'Bandar Dua', 'Jangka Buya', 'Meurah Dua', 'Meureudu', 'Panteraja', 'Trienggadeng', 'Ulim'],
    ];

    public function up(): void
    {
        Schema::create('ref_kota', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->json('kecamatan');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        $urutan = 1;
        foreach (self::DATA_AWAL as $nama => $kecamatan) {
            DB::table('ref_kota')->insert([
                'nama' => $nama,
                'kecamatan' => json_encode($kecamatan),
                'urutan' => $urutan++,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Permission dibuat di migration (pola sama dengan ref-penandatangan) supaya
        // instalasi berjalan tidak perlu RoleSeeder. Awalnya hanya admin yang punya akses.
        if (Schema::hasTable('permissions') && ! DB::table('permissions')->where('key', 'ref-lokasi')->exists()) {
            DB::table('permissions')->insert([
                'key' => 'ref-lokasi',
                'label' => 'Referensi Kota/Kecamatan',
                'group' => 'Referensi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permission_role')->whereIn('permission_id', function ($q) {
            $q->select('id')->from('permissions')->where('key', 'ref-lokasi');
        })->delete();

        DB::table('permissions')->where('key', 'ref-lokasi')->delete();

        Schema::dropIfExists('ref_kota');
    }
};
