<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\User;
use App\Models\WorkUnit;
use Database\Seeders\ThesisDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThesisDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_skips_a_database_that_already_has_accounts(): void
    {
        $this->seed(ThesisDemoSeeder::class);
        $users = User::count();
        $reports = \App\Models\Assessment::count();

        $this->seed(ThesisDemoSeeder::class);

        $this->assertSame($users, User::count());
        $this->assertSame($reports, \App\Models\Assessment::count());
    }

    public function test_seeder_builds_single_opd_scope_with_usable_periods(): void
    {
        $this->seed(ThesisDemoSeeder::class);

        // Lingkup skripsi: satu instansi, tanpa akun Super Admin/BKPSDM.
        $this->assertSame(1, WorkUnit::count());
        $this->assertFalse(User::whereHas('role', fn ($q) => $q->where('code', 'super_admin'))->exists());
        $this->assertSame(25, User::whereHas('role', fn ($q) => $q->whereIn('level', [1, 2, 3]))->count());
        $this->assertSame(0, User::where('email', 'not like', '%@sikap.test')->count());

        $past = AssessmentPeriod::where('is_legacy', false)->where('status', 'closed')->sole();
        $current = AssessmentPeriod::where('is_legacy', false)->where('status', 'open')->sole();
        $this->assertTrue($current->acceptsSubmissions());
        $this->assertSame($past->tasks()->count(), $past->assessments()->count());
        $this->assertGreaterThan(0, $current->assessments()->count());
        $this->assertLessThan($current->tasks()->count(), $current->assessments()->count());
        foreach ([$past, $current] as $period) {
            $dates = Assessment::where('assessment_period_id', $period->id)->get()->map(fn ($a) => $a->created_at->timezone('Asia/Jakarta')->toDateString());
            $this->assertGreaterThanOrEqual($period->starts_on->toDateString(), $dates->min());
            $this->assertLessThanOrEqual($period->ends_on->toDateString(), $dates->max());
        }

        // Halaman utama tampil dengan data demo untuk setiap peran.
        $admin = User::where('email', 'admin@sikap.test')->sole();
        foreach (['admin.visualizations', 'admin.summary', 'admin.monitoring', 'admin.activity', 'admin.employees.index'] as $route) {
            $this->actingAs($admin)->get(route($route, ['period' => $current->id]))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.visualizations', ['period' => $past->id]))->assertOk();

        // Tautan antarhalaman membawa periode dan bidang; Kadis melihat progres laporan tanpa tautan ke Monitoring.
        $department = \App\Models\Department::where('work_unit_id', $current->work_unit_id)->orderBy('id')->first();
        $this->actingAs($admin)->get(route('admin.monitoring', ['period' => $current->id, 'department' => $department->id]))->assertOk()
            ->assertSee(e(route('admin.summary', ['period' => $current->id, 'department' => $department->id])), false)->assertSee('Lihat hasil periode ini');
        $this->get(route('admin.summary', ['period' => $current->id]))->assertOk()->assertSee('laporan masuk')->assertSee('sisa 21 hari')
            ->assertSee(e(route('admin.monitoring', ['period' => $current->id])), false)->assertSee('Pantau progres');
        $this->get(route('admin.summary', ['period' => $past->id]))->assertOk()->assertSee('Periode ditutup')->assertDontSee('sisa ');
        $this->actingAs(User::where('email', 'kadis@sikap.test')->sole())->get(route('admin.summary'))->assertOk()
            ->assertSee('laporan masuk')->assertDontSee('Pantau progres')->assertDontSee(route('admin.monitoring'));
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder(['Progres Periode', 'Progres per bidang', 'Bidang E-Government', 'Hasil Periode Terpilih'])->assertDontSee('Kategori hasil per bidang')
            ->assertSee('Sisa 21 hari')->assertDontSee('Penilaian Terbaru');
        $this->actingAs(User::where('email', 'kadis@sikap.test')->sole())->get(route('dashboard'))->assertOk()->assertSee('Ringkasan Evaluasi')
            ->assertDontSee('Rata-rata per aspek')->assertSee('class="dash-ring is-small"', false);
        $this->actingAs(User::where('email', 'staff1.1@sikap.test')->sole())->get(route('assessment.history'))->assertOk()->assertSee('data-history-status="sent"', false);
    }
}
