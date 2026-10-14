<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PeriodMigrationTest extends TestCase
{
    public function test_legacy_migration_preserves_reports_details_and_user_data(): void
    {
        $originalConnection = DB::getDefaultConnection();
        config(['database.connections.migration_check' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:', 'url' => null])]);
        DB::setDefaultConnection('migration_check');
        Schema::clearResolvedInstance('db.schema');
        try {
            $path = 'database/migrations/2026_10_07_000003_add_periods_and_employee_status.php';
            $earlier = collect(glob(database_path('migrations/*.php')))->map(fn ($file) => 'database/migrations/'.basename($file))->filter(fn ($file) => $file < $path)->values()->all();
            Artisan::call('migrate', ['--database' => 'migration_check', '--path' => $earlier, '--force' => true]);
            DB::table('roles')->insert(['id' => 1, 'name' => 'Pegawai', 'level' => 3]);
            DB::table('departments')->insert(['id' => 1, 'name' => 'Bidang A']);
            foreach ([1, 2] as $id) {
                DB::table('users')->insert(['id' => $id, 'name' => 'Staff '.$id, 'email' => 'staff'.$id.'@example.com', 'password' => 'unchanged-hash', 'role_id' => 1, 'department_id' => 1]);
            }
            DB::table('aspects')->insert(['id' => 1, 'name' => 'Aspek 1']);
            DB::table('assessments')->insert(['id' => 1, 'evaluator_id' => 1, 'evaluatee_id' => 2, 'recommendation_status' => 1, 'created_at' => '2026-01-15 10:00:00', 'updated_at' => '2026-01-15 10:00:00']);
            DB::table('assessment_details')->insert(['id' => 1, 'assessment_id' => 1, 'aspect_id' => 1, 'score' => 8]);
            Artisan::call('migrate', ['--database' => 'migration_check', '--path' => $path, '--force' => true]);
            $this->assertDatabaseHas('assessments', ['id' => 1, 'evaluatee_name' => 'Staff 2', 'created_at' => '2026-01-15 10:00:00'], 'migration_check');
            $this->assertDatabaseHas('assessment_details', ['id' => 1, 'assessment_id' => 1, 'score' => 8], 'migration_check');
            $this->assertDatabaseHas('users', ['id' => 1, 'password' => 'unchanged-hash', 'is_active' => true], 'migration_check');
            $this->assertDatabaseHas('assessment_periods', ['status' => 'archived', 'starts_on' => '2026-01-15', 'is_legacy' => true], 'migration_check');
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        } finally {
            DB::purge('migration_check');
            DB::setDefaultConnection($originalConnection);
            Schema::clearResolvedInstance('db.schema');
        }
    }
}
