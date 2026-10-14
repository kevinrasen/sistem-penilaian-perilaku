<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicate = DB::table('assessments')
            ->select('evaluator_id', 'evaluatee_id')
            ->groupBy('evaluator_id', 'evaluatee_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate) {
            throw new RuntimeException('Terdapat penilaian ganda. Tinjau data sebelum menambahkan batas unik.');
        }

        Schema::table('assessments', function (Blueprint $table) {
            $table->unique(['evaluator_id', 'evaluatee_id']);
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropUnique(['evaluator_id', 'evaluatee_id']);
        });
    }
};
