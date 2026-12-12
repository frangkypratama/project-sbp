<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permission_role')->whereIn('permission_id', function ($q) {
            $q->select('id')->from('permissions')->where('key', 'database');
        })->delete();

        DB::table('permissions')->where('key', 'database')->delete();
    }

    public function down(): void
    {
        // Permission 'database' sekarang admin-only (middleware 'admin'), tidak dikembalikan.
    }
};
