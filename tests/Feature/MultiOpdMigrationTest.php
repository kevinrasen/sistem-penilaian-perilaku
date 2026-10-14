<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiOpdMigrationTest extends TestCase
{
    public function test_upgrade_preserves_old_accounts_report_scores_questions_and_logo(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.opd_migration' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:', 'url' => null])]);
        DB::setDefaultConnection('opd_migration');
        Schema::clearResolvedInstance('db.schema');
        try {
            $path = 'database/migrations/2026_10_14_000001_add_multi_opd_and_instrument_versions.php';
            $earlier = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => 'database/migrations/'.basename($f))->filter(fn ($f) => $f < $path)->all();
            Artisan::call('migrate', ['--database' => 'opd_migration', '--path' => $earlier, '--force' => true]);
            DB::table('roles')->insert([['id' => 1, 'name' => 'Admin', 'level' => 0], ['id' => 2, 'name' => 'Staff', 'level' => 3]]);
            DB::table('departments')->insert(['id' => 1, 'name' => 'Bidang Awal']);
            foreach ([1, 2] as $id) {
                DB::table('users')->insert(['id' => $id, 'name' => 'Pegawai Awal '.$id, 'email' => 'awal'.$id.'@example.com', 'password' => 'unchanged-hash', 'role_id' => 2, 'department_id' => 1, 'bio' => 'Arsip bio']);
            }
            DB::table('aspects')->insert(['id' => 1, 'name' => 'Pertanyaan lama', 'description' => 'Isi lama']);
            DB::table('organization_settings')->insert(['id' => 1, 'logo_path' => 'organization/original.png']);
            DB::table('assessments')->insert(['id' => 1, 'evaluator_id' => 1, 'evaluatee_id' => 2, 'recommendation_status' => 1, 'evaluatee_name' => 'Snapshot Lama', 'assessment_period_id' => 1, 'created_at' => '2026-01-15 10:00:00']);
            DB::table('assessment_details')->insert(['id' => 1, 'assessment_id' => 1, 'aspect_id' => 1, 'score' => 8]);
            Artisan::call('migrate', ['--database' => 'opd_migration', '--path' => $path, '--force' => true]);
            $this->assertDatabaseHas('users', ['id' => 1, 'name' => 'Pegawai Awal 1', 'password' => 'unchanged-hash', 'email' => 'awal1@example.com', 'bio' => 'Arsip bio', 'work_unit_id' => 1], 'opd_migration');
            $this->assertDatabaseHas('assessments', ['id' => 1, 'evaluatee_name' => 'Snapshot Lama', 'created_at' => '2026-01-15 10:00:00'], 'opd_migration');
            $this->assertDatabaseHas('assessment_details', ['id' => 1, 'aspect_id' => 1, 'score' => 8], 'opd_migration');
            $this->assertDatabaseHas('aspects', ['id' => 1, 'name' => 'Pertanyaan lama', 'description' => 'Isi lama', 'instrument_version_id' => 1], 'opd_migration');
            $this->assertDatabaseHas('work_units', ['id' => 1, 'logo_path' => 'organization/original.png'], 'opd_migration');
            $this->assertDatabaseHas('roles', ['id' => 1, 'code' => 'opd_admin'], 'opd_migration');
            $this->assertDatabaseHas('roles', ['code' => 'super_admin', 'level' => -1], 'opd_migration');
            $this->assertDatabaseHas('instrument_versions', ['id' => 1, 'scale_min' => 1, 'scale_max' => 10, 'conversion_multiplier' => 10, 'status' => 'published'], 'opd_migration');
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        } finally {
            DB::purge('opd_migration');
            DB::setDefaultConnection($original);
            Schema::clearResolvedInstance('db.schema');
        }
    }
}
