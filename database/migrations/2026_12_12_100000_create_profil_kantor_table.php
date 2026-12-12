<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profil Kantor: identitas kantor yang dipakai di kop surat, nomor dokumen,
 * tempat tanda tangan, dan nama aplikasi. Satu baris saja (id = 1).
 *
 * Nilai awal sengaja diisi data KPPBC TMP C Banda Aceh (nilai yang sebelumnya
 * tertulis langsung di kode) supaya instalasi yang sudah berjalan tidak berubah
 * tampilannya. Kantor lain cukup mengganti isinya lewat menu System → Profil Kantor
 * atau saat `php artisan p2:install`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_kantor', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aplikasi');
            $table->string('nama_kanwil');
            $table->string('nama_kantor');
            $table->string('nama_kantor_sedang');
            $table->string('nama_kantor_singkat');
            $table->string('alamat');
            $table->string('telepon')->nullable();
            $table->string('faksimile')->nullable();
            $table->string('laman')->nullable();
            $table->string('kontak_layanan')->nullable();
            $table->string('surel')->nullable();
            $table->string('kota');
            $table->string('kode_nomor_kantor', 50);
            $table->string('kode_nomor_seksi', 50);
            $table->string('jabatan_kepala_seksi');
            $table->string('lokasi_tugas')->nullable();
            $table->string('lokasi_tugas_singkat')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        DB::table('profil_kantor')->insert([
            'id' => 1,
            'nama_aplikasi' => 'P2 Banda Aceh',
            'nama_kanwil' => 'Kantor Wilayah Direktorat Jenderal Bea dan Cukai Aceh',
            'nama_kantor' => 'Kantor Pengawasan dan Pelayanan Bea dan Cukai Tipe Madya Pabean C Banda Aceh',
            'nama_kantor_sedang' => 'KPPBC Tipe Madya Pabean C Banda Aceh',
            'nama_kantor_singkat' => 'KPPBC TMP C Banda Aceh',
            'alamat' => 'Jalan Soekarno Hatta Nomor 3a, Geuceu Menara, Banda Aceh 23241',
            'telepon' => '(0651) 43137',
            'faksimile' => '(0651) 43136',
            'laman' => 'www.beacukai.go.id',
            'kontak_layanan' => '1500225',
            'surel' => 'bcaceh@customs.go.id',
            'kota' => 'Banda Aceh',
            'kode_nomor_kantor' => 'KBC.0102',
            'kode_nomor_seksi' => 'KBC.010202',
            'jabatan_kepala_seksi' => 'Kepala Seksi Penindakan dan Penyidikan',
            'lokasi_tugas' => 'Bandara Internasional Sultan Iskandar Muda',
            'lokasi_tugas_singkat' => 'Bandara SIM',
            'logo_path' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_kantor');
    }
};
