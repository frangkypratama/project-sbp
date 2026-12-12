<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_penandatangan', function (Blueprint $table) {
            $table->id();
            $table->string('dokumen', 20); // lphp, lp, lpp, lpf, split, lhp
            $table->string('peran', 30);   // konseptor, pemeriksa, pengampu, dst.
            $table->foreignId('petugas_id')->nullable()->constrained('petugas')->nullOnDelete();
            $table->timestamps();

            $table->unique(['dokumen', 'peran']);
        });

        // Permission dibuat di sini (bukan hanya di seeder) supaya instalasi yang sudah
        // berjalan tidak perlu menjalankan RoleSeeder, yang akan menimpa permission role
        // 'user'. Awalnya hanya admin yang punya akses.
        if (! DB::table('permissions')->where('key', 'ref-penandatangan')->exists()) {
            DB::table('permissions')->insert([
                'key' => 'ref-penandatangan',
                'label' => 'Referensi Penandatangan',
                'group' => 'Referensi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permission_role')->whereIn('permission_id', function ($q) {
            $q->select('id')->from('permissions')->where('key', 'ref-penandatangan');
        })->delete();

        DB::table('permissions')->where('key', 'ref-penandatangan')->delete();

        Schema::dropIfExists('ref_penandatangan');
    }
};
