<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Form petugas (tambah & edit) secara sengaja mengizinkan Pangkat/Golongan
        // dan Jabatan dikosongkan (lihat opsi "- Kosongkan -" di modal edit), tapi
        // ketiga kolom ini masih NOT NULL sejak migrasi awal — submit tanpa
        // mengisinya menyebabkan error 500 (NOT NULL constraint violation).
        Schema::table('petugas', function (Blueprint $table) {
            $table->string('pangkat')->nullable()->change();
            $table->string('golongan')->nullable()->change();
            $table->string('jabatan')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('petugas', function (Blueprint $table) {
            $table->string('pangkat')->nullable(false)->change();
            $table->string('golongan')->nullable(false)->change();
            $table->string('jabatan')->nullable(false)->change();
        });
    }
};
