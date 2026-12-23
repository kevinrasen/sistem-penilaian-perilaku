<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Rincian perubahan sebelum -> sesudah untuk kejadian sensitif (misalnya ubah peran atau status akun).
// Kata sandi tidak pernah disimpan di kolom ini.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->json('diff')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn('diff');
        });
    }
};
