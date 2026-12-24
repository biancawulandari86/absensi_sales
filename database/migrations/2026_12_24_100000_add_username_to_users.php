<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 50)->nullable()->unique();
            });
        }

        // Username awal = bagian email sebelum "@". Kembar / terlalu pendek = ditambah _id.
        foreach (DB::table('users')->whereNull('username')->orderBy('id')->get(['id', 'email']) as $u) {
            $base = substr(preg_replace('/[^a-z0-9._-]/', '', strtolower(strstr($u->email, '@', true) ?: $u->email)), 0, 40);
            if (strlen($base) < 3 || DB::table('users')->where('username', $base)->exists()) {
                $base .= '_' . $u->id;
            }
            DB::table('users')->where('id', $u->id)->update(['username' => $base]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
