<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite rebuilds the referenced table when adding the period foreign key.
            Schema::withoutForeignKeyConstraints(fn () => $this->migrateUp());
        } else {
            $this->migrateUp();
        }
    }

    private function migrateUp(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_active')->default(true));
        Schema::create('assessment_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 16)->default('draft');
            $table->boolean('is_legacy')->default(false);
            $table->timestamps();
        });
        Schema::create('assessment_period_user', function (Blueprint $table) {
            $table->foreignId('assessment_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->primary(['assessment_period_id', 'user_id']);
        });
        Schema::create('assessment_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_period_id')->constrained()->restrictOnDelete();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('evaluatee_id')->constrained('users')->restrictOnDelete();
            $table->string('evaluator_name');
            $table->string('evaluatee_name');
            $table->string('evaluator_department')->nullable();
            $table->string('evaluatee_department')->nullable();
            $table->unsignedBigInteger('evaluatee_department_id')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->unique(['assessment_period_id', 'evaluator_id', 'evaluatee_id'], 'period_task_pair_unique');
        });
        $legacyId = DB::table('assessment_periods')->insertGetId([
            'name' => 'Arsip Penilaian Awal', 'status' => 'archived', 'is_legacy' => true,
            'starts_on' => substr(DB::table('assessments')->min('created_at') ?? now()->toDateString(), 0, 10),
            'ends_on' => substr(DB::table('assessments')->max('created_at') ?? now()->toDateString(), 0, 10),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Schema::table('assessments', function (Blueprint $table) use ($legacyId) {
            $table->foreignId('assessment_period_id')->default($legacyId)->constrained()->restrictOnDelete();
            $table->string('evaluator_name')->nullable();
            $table->string('evaluatee_name')->nullable();
            $table->string('department_name')->nullable();
            $table->unsignedBigInteger('department_id_snapshot')->nullable();
            $table->unique(['assessment_period_id', 'evaluator_id', 'evaluatee_id'], 'period_assessment_pair_unique');
        });
        // MySQL needs an evaluator-leading index for the existing foreign key before dropping the old unique index.
        Schema::table('assessments', fn (Blueprint $table) => $table->index('evaluator_id', 'assessment_evaluator_lookup'));
        Schema::table('assessments', fn (Blueprint $table) => $table->dropUnique(['evaluator_id', 'evaluatee_id']));
        $users = DB::table('users')->leftJoin('departments', 'users.department_id', '=', 'departments.id')
            ->select('users.id', 'users.name', 'users.department_id', 'departments.name as department_name')->get()->keyBy('id');
        foreach (DB::table('assessments')->get() as $report) {
            $target = $users[$report->evaluatee_id];
            DB::table('assessments')->where('id', $report->id)->update([
                'evaluator_name' => $users[$report->evaluator_id]->name, 'evaluatee_name' => $target->name,
                'department_name' => $target->department_name, 'department_id_snapshot' => $target->department_id,
            ]);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::withoutForeignKeyConstraints(fn () => $this->migrateDown());
        } else {
            $this->migrateDown();
        }
    }

    private function migrateDown(): void
    {
        if (DB::table('assessments')->select('evaluator_id', 'evaluatee_id')->groupBy('evaluator_id', 'evaluatee_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Riwayat antarperiode harus dipertahankan; rollback tidak dapat menggabungkan pasangan penilai.');
        }
        Schema::table('assessments', function (Blueprint $table) {
            $table->unique(['evaluator_id', 'evaluatee_id']);
            $table->dropUnique('period_assessment_pair_unique');
            $table->dropForeign(['assessment_period_id']);
            $table->dropIndex('assessment_evaluator_lookup');
            $table->dropColumn(['assessment_period_id', 'evaluator_name', 'evaluatee_name', 'department_name', 'department_id_snapshot']);
        });
        Schema::dropIfExists('assessment_tasks');
        Schema::dropIfExists('assessment_period_user');
        Schema::dropIfExists('assessment_periods');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
    }
};
