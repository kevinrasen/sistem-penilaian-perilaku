<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fitur Kirim Pengingat dihapus dari lingkup sistem (2026-12-23), jadi kolom penanda pengingat tidak dipakai lagi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_tasks', function (Blueprint $table) {
            $table->dropColumn('reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_tasks', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable();
        });
    }
};
