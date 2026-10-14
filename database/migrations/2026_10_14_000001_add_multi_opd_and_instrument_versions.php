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
            Schema::withoutForeignKeyConstraints(fn () => $this->upgrade());
        } else {
            $this->upgrade();
        }
    }

    private function upgrade(): void
    {
        Schema::create('work_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });
        $unitId = DB::table('work_units')->insertGetId(['code' => 'DISKOMINFOSTANDI', 'name' => 'DISKOMINFOSTANDI Kota Bekasi', 'is_active' => true,
            'logo_path' => DB::table('organization_settings')->where('id', 1)->value('logo_path'), 'created_at' => now(), 'updated_at' => now()]);
        Schema::table('roles', fn (Blueprint $table) => $table->string('code')->nullable()->unique());
        foreach ([0 => 'opd_admin', 1 => 'kadis', 2 => 'kabid', 3 => 'staff'] as $level => $code) {
            DB::table('roles')->where('level', $level)->update(['code' => $code]);
        }
        DB::table('roles')->where('level', 0)->update(['name' => 'Admin OPD']);
        if (DB::table('roles')->exists()) {
            DB::table('roles')->insert(['name' => 'Super Admin BKPSDM', 'code' => 'super_admin', 'level' => -1]);
        }
        Schema::table('departments', function (Blueprint $table) use ($unitId) {
            $table->foreignId('work_unit_id')->default($unitId)->constrained()->restrictOnDelete();
            $table->string('code', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unique(['work_unit_id', 'code']);
        });
        foreach (DB::table('departments')->orderBy('id')->get() as $department) {
            DB::table('departments')->where('id', $department->id)->update(['code' => 'BIDANG-'.$department->id]);
        }
        Schema::table('users', function (Blueprint $table) use ($unitId) {
            $table->foreignId('work_unit_id')->nullable()->default($unitId)->constrained()->restrictOnDelete();
            $table->string('nip', 40)->nullable()->unique();
        });
        Schema::create('instruments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->foreignId('work_unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('instrument_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('title', 150);
            $table->text('instructions')->nullable();
            $table->integer('scale_min');
            $table->integer('scale_max');
            $table->decimal('low_boundary', 10, 2);
            $table->decimal('high_boundary', 10, 2);
            $table->json('score_labels')->nullable();
            $table->decimal('conversion_multiplier', 10, 4)->nullable();
            $table->string('status', 16)->default('draft');
            $table->timestamps();
            $table->unique(['instrument_id', 'number']);
        });
        $instrumentId = DB::table('instruments')->insertGetId(['code' => 'PERILAKU-AWAL', 'name' => 'Instrumen Perilaku Awal', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $versionId = DB::table('instrument_versions')->insertGetId(['instrument_id' => $instrumentId, 'number' => 1, 'title' => 'Instrumen Perilaku Awal', 'scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8, 'conversion_multiplier' => 10, 'status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
        Schema::table('aspects', function (Blueprint $table) use ($versionId) {
            $table->foreignId('instrument_version_id')->default($versionId)->constrained()->restrictOnDelete();
            $table->unsignedInteger('position')->default(1);
        });
        foreach (DB::table('aspects')->orderBy('id')->get() as $index => $aspect) {
            DB::table('aspects')->where('id', $aspect->id)->update(['position' => $index + 1]);
        }
        Schema::table('assessment_periods', function (Blueprint $table) use ($unitId, $versionId) {
            $table->foreignId('work_unit_id')->default($unitId)->constrained()->restrictOnDelete();
            $table->foreignId('instrument_version_id')->default($versionId)->constrained()->restrictOnDelete();
        });
        Schema::table('assessment_tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('evaluator_department_id')->nullable();
            $table->integer('evaluator_level')->nullable();
            $table->integer('evaluatee_level')->nullable();
        });
        // Keep unknown historical job levels unset rather than fabricating them from current accounts.
        Schema::table('assessment_details', fn (Blueprint $table) => $table->integer('score')->change());
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi multi-OPD tidak dibatalkan otomatis karena harus mempertahankan versi instrumen dan kepemilikan data historis.');
    }
};
