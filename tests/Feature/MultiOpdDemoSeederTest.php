<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\MultiOpdDemoSeeder;
use Database\Seeders\ThesisDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiOpdDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_super_admin_and_three_opds_on_an_empty_database(): void
    {
        $this->seed(MultiOpdDemoSeeder::class);

        $this->assertSame(['BKPSDM', 'DISDUKCAPIL', 'DISKOMINFOSTANDI'], WorkUnit::orderBy('code')->pluck('code')->all());
        $super = User::where('email', 'superadmin@sikap.test')->sole();
        $this->assertTrue($super->isSuperAdmin());
        $this->assertNull($super->work_unit_id);
        $this->assertSame(0, User::where('email', 'not like', '%@sikap.test')->count());
        foreach (WorkUnit::all() as $unit) {
            $this->assertSame(1, AssessmentPeriod::where('work_unit_id', $unit->id)->where('status', 'closed')->count());
            $current = AssessmentPeriod::where('work_unit_id', $unit->id)->where('status', 'open')->sole();
            $this->assertTrue($current->acceptsSubmissions());
            $this->assertGreaterThan(0, $current->assessments()->count());
            $this->assertLessThan($current->tasks()->count(), $current->assessments()->count());
        }

        // Super Admin melihat semua OPD; Admin OPD tetap terbatas pada unitnya.
        $this->actingAs($super)->get(route('dashboard'))->assertOk()->assertSee('BKPSDM Kota Bekasi')->assertSee('DISDUKCAPIL Kota Bekasi');
        foreach (['admin.units.index', 'admin.employees.index', 'admin.periods.index', 'admin.monitoring', 'admin.summary', 'admin.visualizations', 'admin.activity', 'admin.instruments.index'] as $route) {
            $this->actingAs($super)->get(route($route))->assertOk();
        }
        $this->actingAs(User::where('email', 'admin.bkpsdm@sikap.test')->sole())->get(route('admin.employees.index'))
            ->assertOk()->assertSee('Rahmat Hidayat')->assertDontSee('Hendra Wijayakusuma');
        $this->actingAs(User::where('email', 'staff1.1.dukcapil@sikap.test')->sole())->get(route('assessment.index'))->assertOk();
    }

    public function test_seeder_adds_to_an_existing_thesis_demo_without_changing_it_and_runs_once(): void
    {
        $this->seed(ThesisDemoSeeder::class);
        $thesisUsers = User::pluck('email')->sort()->values();
        $thesisReports = Assessment::count();

        $this->seed(MultiOpdDemoSeeder::class);
        $total = User::count();
        $this->seed(MultiOpdDemoSeeder::class);

        $this->assertSame($total, User::count());
        $unit = WorkUnit::where('code', 'DISKOMINFOSTANDI')->sole();
        $this->assertEquals($thesisUsers, User::where('work_unit_id', $unit->id)->pluck('email')->sort()->values());
        $this->assertSame($thesisReports, Assessment::whereHas('period', fn ($q) => $q->where('work_unit_id', $unit->id))->count());
    }

    public function test_seeder_never_touches_a_database_without_the_demo_accounts(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        User::factory()->create(['email' => 'pegawai@instansi.example']);

        $this->seed(MultiOpdDemoSeeder::class);

        $this->assertSame(1, User::count());
    }
}
