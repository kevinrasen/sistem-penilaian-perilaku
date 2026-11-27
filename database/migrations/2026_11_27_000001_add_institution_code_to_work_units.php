<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_units', function (Blueprint $table) {
            $table->string('institution_code', 40)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('work_units', function (Blueprint $table) {
            $table->dropUnique(['institution_code']);
            $table->dropColumn('institution_code');
        });
    }
};
