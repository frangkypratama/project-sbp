<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus tabel foto generasi lama (pra-Spatie MediaLibrary). Semua foto sudah dipindahkan ke
 * tabel `media` (koleksi `photos` pada Lpt dan `foto` pada PencacahanSbp), dan tidak ada kode
 * yang membaca kedua tabel ini lagi.
 *
 * PERHATIAN: data di kedua tabel ikut terhapus. down() hanya membuat ulang skemanya (kosong).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('lpt_photos');
        Schema::dropIfExists('pencacahan_photos');
    }

    public function down(): void
    {
        Schema::create('lpt_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lpt_id')->references('id')->on('lpt')->onDelete('cascade');
            $table->string('file_path');
            $table->timestamps();
        });

        Schema::create('pencacahan_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pencacahan_sbp_id')->constrained('pencacahan_sbp')->onDelete('cascade');
            $table->string('path');
            $table->string('filename');
            $table->timestamps();
        });
    }
};
