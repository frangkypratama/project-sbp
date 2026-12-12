<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Akun baru / hasil reset kini diberi password acak sekali pakai dan wajib
 * diganti saat login pertama (sebelumnya password awal = NIP, mudah ditebak).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        // Akun lama yang password-nya masih sama dengan NIP ikut diwajibkan ganti.
        DB::table('users')->whereNotNull('nip')->select('id', 'nip', 'password')->orderBy('id')
            ->each(function ($user) {
                if ($user->password && Hash::check($user->nip, $user->password)) {
                    DB::table('users')->where('id', $user->id)->update(['must_change_password' => true]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
