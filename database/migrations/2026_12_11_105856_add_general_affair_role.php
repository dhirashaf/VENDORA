<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Peran General Affair: penilai item fungsi Engineering untuk vendor Non-Trade.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->updateOrInsert(
            ['code' => 'GENERAL_AFFAIR'],
            ['name' => 'General Affair', 'description' => 'Penilai General Affair, mengisi item fungsi Engineering untuk vendor Non-Trade'],
        );
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('code', 'GENERAL_AFFAIR')->value('id');

        if ($roleId && ! DB::table('users')->where('role_id', $roleId)->exists()) {
            DB::table('roles')->where('id', $roleId)->delete();
        }
    }
};
