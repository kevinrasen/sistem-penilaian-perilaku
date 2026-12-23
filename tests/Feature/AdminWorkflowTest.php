<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\PeriodWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $peer;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Admin', 'Kadis', 'Kabid', 'Pegawai'] as $level => $name) {
            Role::create(['level' => $level, 'name' => $name, 'code' => ['opd_admin', 'kadis', 'kabid', 'staff'][$level]]);
        }
        Department::create(['name' => 'Bidang A']);
        Department::create(['name' => 'Bidang B']);
        for ($i = 1; $i <= 10; $i++) {
            Aspect::create(['name' => 'Aspek '.$i]);
        }
        $super = Role::create(['name' => 'BKPSDM', 'code' => 'super_admin', 'level' => -1]);
        $this->admin = User::factory()->create(['role_id' => $super->id, 'work_unit_id' => null]);
        $this->staff = User::factory()->create(['role_id' => 4, 'department_id' => 1]);
        $this->peer = User::factory()->create(['role_id' => 4, 'department_id' => 1]);
    }

    private function draft(string $name = 'Periode Uji'): AssessmentPeriod
    {
        $period = AssessmentPeriod::create(['name' => $name, 'starts_on' => now('Asia/Jakarta')->subDay(), 'ends_on' => now('Asia/Jakarta')->addDays(7)]);
        $period->participants()->sync([$this->staff->id, $this->peer->id]);

        return $period->fresh();
    }

    private function open(): AssessmentPeriod
    {
        $period = $this->draft();
        app(PeriodWorkflow::class)->transition($period, 'open');

        return $period->fresh();
    }

    private function payload(AssessmentPeriod $period): array
    {
        return ['period_id' => $period->id, 'version_id' => $period->instrument_version_id, 'aspects' => Aspect::pluck('id')->mapWithKeys(fn ($id) => [$id => 8])->all(), 'recommendation' => 1];
    }

    private function employeePayload(User $user): array
    {
        return ['name' => $user->name, 'email' => $user->email, 'work_unit_id' => $user->work_unit_id, 'role_id' => $user->role_id, 'department_id' => $user->department_id, 'is_active' => true];
    }

    public function test_open_period_schedule_can_change_without_rebuilding_tasks_or_reports(): void
    {
        $period = $this->open();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHasNoErrors();
        $taskIds = $period->tasks()->pluck('id')->all();
        $data = ['name' => 'Periode Diperpanjang', 'starts_on' => $period->starts_on->toDateString(), 'ends_on' => now('Asia/Jakarta')->addDays(14)->toDateString()];
        $this->actingAs($this->admin)->get(route('admin.periods.edit', $period))->assertOk()->assertSee('Simpan Perubahan');
        $this->put(route('admin.periods.update', $period), $data)->assertSessionHasNoErrors();
        $this->assertSame('Periode Diperpanjang', $period->fresh()->name);
        $this->assertSame('open', $period->fresh()->status);
        $this->assertSame($taskIds, $period->tasks()->pluck('id')->all());
        $this->assertDatabaseCount('assessments', 1);
        $this->putJson(route('admin.periods.update', $period), [...$data, 'participants' => [$this->staff->id]])->assertUnprocessable();
        $this->putJson(route('admin.periods.update', $period), [...$data, 'instrument_version_id' => $period->instrument_version_id])->assertUnprocessable();
        $this->putJson(route('admin.periods.update', $period), [...$data, 'work_unit_id' => $period->work_unit_id])->assertUnprocessable();
        $this->putJson(route('admin.periods.update', $period), [...$data, 'starts_on' => now('Asia/Jakarta')->addDay()->toDateString()])->assertUnprocessable();
        $this->putJson(route('admin.periods.update', $period), [...$data, 'ends_on' => now('Asia/Jakarta')->subDays(2)->toDateString()])->assertUnprocessable();
        $this->actingAs($this->staff)->put(route('admin.periods.update', $period), $data)->assertForbidden();
        $otherUnit = WorkUnit::create(['code' => 'LAIN', 'name' => 'OPD Lain', 'is_active' => true]);
        $outsider = User::factory()->create(['role_id' => Role::where('code', 'opd_admin')->value('id'), 'work_unit_id' => $otherUnit->id]);
        $this->actingAs($outsider)->get(route('admin.periods.edit', $period))->assertForbidden();
        $this->put(route('admin.periods.update', $period), $data)->assertForbidden();
        $local = User::factory()->create(['role_id' => Role::where('code', 'opd_admin')->value('id'), 'work_unit_id' => $period->work_unit_id]);
        $this->actingAs($local)->get(route('admin.periods.edit', $period))->assertOk();
    }

    public function test_closed_period_can_be_rescheduled_but_archive_remains_immutable(): void
    {
        $period = $this->open();
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $data = ['name' => 'Revisi Jadwal', 'starts_on' => now('Asia/Jakarta')->subDay()->toDateString(), 'ends_on' => now('Asia/Jakarta')->addDays(30)->toDateString()];
        $this->actingAs($this->admin)->put(route('admin.periods.update', $period), $data)->assertSessionHasNoErrors();
        $this->assertSame('closed', $period->fresh()->status);
        app(PeriodWorkflow::class)->transition($period, 'archived');
        $this->put(route('admin.periods.update', $period), $data)->assertForbidden();
        $this->get(route('admin.periods.edit', $period))->assertForbidden();
        $legacy = $this->draft();
        $legacy->update(['is_legacy' => true]);
        $this->get(route('admin.periods.edit', $legacy))->assertForbidden();
        $this->put(route('admin.periods.update', $legacy), $data)->assertForbidden();
    }

    public function test_schedule_preserves_report_dates_in_wib(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-12 20:00:00', 'UTC'));
        $period = $this->open();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHasNoErrors();
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $data = ['name' => 'Batas WIB', 'starts_on' => '2026-11-12', 'ends_on' => '2026-11-12'];
        $this->actingAs($this->admin)->putJson(route('admin.periods.update', $period), $data)->assertUnprocessable();
        $this->put(route('admin.periods.update', $period), [...$data, 'ends_on' => '2026-11-13'])->assertSessionHasNoErrors();
        $this->travelBack();
    }

    public function test_dashboard_sections_insights_and_recommendation_order(): void
    {
        $period = $this->open();
        $this->actingAs($this->staff)->get(route('assessment.create', $this->peer))->assertOk()->assertSeeInOrder(['Belum Layak', 'Ya, Sangat Layak']);
        $this->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('dashboard', ['period' => $period->id]))->assertOk()
            ->assertDontSee('class="organization-brand', false)
            ->assertSeeInOrder(['Progres Perangkat Daerah', 'Akses Cepat', 'Hasil Periode Terpilih'])
            ->assertDontSee('Kategori hasil per bidang')->assertDontSee('Rata-rata per aspek')->assertDontSee('Penilaian Terbaru')->assertDontSee('Kesimpulan Hasil');
        $this->get(route('admin.summary', ['period' => $period->id]))->assertOk()->assertDontSee('Kesimpulan Hasil')->assertDontSee('@if(')->assertDontSee('@endif')
            ->assertViewHas('summaries', fn ($rows) => $rows->first()['insight']['category'] === 'high' && $rows->first()['insight']['provisional']);
        $this->get(route('admin.summary', ['period' => $period->id, 'department' => 2]))->assertOk()->assertSee('Belum ada hasil penilaian.')->assertDontSee($this->peer->name);
    }

    public function test_period_cards_show_real_progress_filter_and_unknown_draft_progress(): void
    {
        $period = $this->open();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('admin.periods.index', ['unit' => $period->work_unit_id]))->assertOk()
            ->assertSee('period-grid')->assertSee('50,0% selesai')->assertSee('1/2 tugas')
            ->assertSee('Ubah periode '.$period->name)->assertSee('Tutup Periode');
        $draft = $this->draft('Draft Belum Ada Tugas');
        $this->get(route('admin.periods.index'))->assertOk()->assertSee('Tugas dibuat saat periode dibuka.')->assertSee($draft->name);
        $other = \App\Models\WorkUnit::create(['name' => 'OPD Tanpa Periode', 'code' => 'KOSONG', 'is_active' => true]);
        $this->get(route('admin.periods.index', ['unit' => $other->id]))->assertOk()->assertSee('Belum ada periode untuk OPD ini.')->assertDontSee($period->name);
        $this->getJson(route('admin.periods.index', ['unit' => 999999]))->assertUnprocessable();
    }

    public function test_management_and_export_are_admin_only(): void
    {
        foreach (['admin.employees.index', 'admin.employees.create', 'admin.periods.index', 'admin.periods.create', 'admin.monitoring', 'admin.history', 'admin.summary.export'] as $route) {
            $this->get(route($route, ['format' => 'csv']))->assertRedirect(route('login'));
        }
        $this->actingAs($this->staff);
        foreach (['admin.employees.index', 'admin.periods.index', 'admin.monitoring', 'admin.summary.export'] as $route) {
            $this->get(route($route, ['format' => 'csv']))->assertForbidden();
        }
        $this->post(route('admin.employees.store'), [])->assertForbidden();
        $this->post(route('admin.periods.store'), [])->assertForbidden();
        $this->patch(route('admin.periods.transition', $this->draft()), ['status' => 'open'])->assertForbidden();
    }

    public function test_default_validation_messages_are_in_indonesian(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->actingAs($this->admin)->post(route('admin.employees.store'), ['email' => 'bukan-email'])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.', 'email' => 'Email harus berupa alamat email yang valid.']);
    }

    public function test_employee_creation_validation_and_inactive_session_enforcement(): void
    {
        $this->actingAs($this->admin)->post(route('admin.employees.store'), ['name' => 'Staff Baru', 'email' => 'new@example.com', 'work_unit_id' => 1, 'role_id' => 4, 'department_id' => 1, 'is_active' => 1, 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['name' => 'Staff Baru', 'is_active' => true]);
        $this->putJson(route('admin.employees.update', $this->staff), array_replace($this->employeePayload($this->staff), ['department_id' => null]))->assertUnprocessable();
        $this->putJson(route('admin.employees.update', $this->admin), array_replace($this->employeePayload($this->admin), ['is_active' => false]))->assertUnprocessable();
        $this->put(route('admin.employees.update', $this->staff), array_replace($this->employeePayload($this->staff), ['is_active' => false]))->assertSessionHasNoErrors();
        $this->actingAs($this->staff->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_draft_participants_dates_and_lifecycle_are_validated(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.periods.store'), ['name' => 'Bad', 'starts_on' => '2026-10-10', 'ends_on' => '2026-10-09', 'participants' => [$this->staff->id, $this->peer->id]])->assertUnprocessable();
        $this->postJson(route('admin.periods.store'), ['name' => 'Bad', 'starts_on' => now()->toDateString(), 'ends_on' => now()->toDateString(), 'participants' => [$this->admin->id, $this->staff->id]])->assertUnprocessable();
        $period = $this->draft();
        $this->patch(route('admin.periods.transition', $period), ['status' => 'open'])->assertSessionHasNoErrors();
        $this->assertSame(2, $period->tasks()->count());
        $this->putJson(route('admin.periods.update', $period), ['name' => 'Changed', 'starts_on' => now()->toDateString(), 'ends_on' => now()->toDateString(), 'participants' => [$this->staff->id, $this->peer->id]])->assertUnprocessable()->assertJsonValidationErrors('participants');
        $this->patchJson(route('admin.periods.transition', $this->draft('Other')), ['status' => 'open'])->assertUnprocessable();
        $this->putJson(route('admin.employees.update', $this->staff), array_replace($this->employeePayload($this->staff), ['department_id' => 2]))->assertUnprocessable();
        $this->patch(route('admin.periods.transition', $period), ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->patch(route('admin.periods.transition', $period), ['status' => 'open'])->assertSessionHasNoErrors();
        $this->assertSame(2, $period->tasks()->count());
        $this->patch(route('admin.periods.transition', $period), ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->patch(route('admin.periods.transition', $period), ['status' => 'archived'])->assertSessionHasNoErrors();
        $this->patchJson(route('admin.periods.transition', $period), ['status' => 'open'])->assertUnprocessable();
    }

    public function test_same_pair_can_submit_in_new_period_and_stale_forms_are_rejected(): void
    {
        $first = $this->open();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($first))->assertSessionHas('success');
        $this->post(route('assessment.store', $this->peer), $this->payload($first))->assertSessionHas('error');
        app(PeriodWorkflow::class)->transition($first, 'closed');
        $this->post(route('assessment.store', $this->peer), $this->payload($first))->assertForbidden();
        $second = $this->open();
        $this->postJson(route('assessment.store', $this->peer), $this->payload($first))->assertUnprocessable();
        $this->post(route('assessment.store', $this->peer), $this->payload($second))->assertSessionHas('success');
        $this->assertDatabaseCount('assessments', 2);
        $this->assertDatabaseCount('assessment_details', 20);
    }

    public function test_dates_and_assigned_participants_control_access(): void
    {
        $period = $this->open();
        $outsider = User::factory()->create(['role_id' => 4, 'department_id' => 1]);
        $this->actingAs($outsider)->get(route('assessment.create', $this->peer))->assertForbidden();
        $period->update(['starts_on' => now('Asia/Jakarta')->addDay()]);
        $this->actingAs($this->staff)->get(route('assessment.create', $this->peer))->assertForbidden();
        $period->update(['starts_on' => now('Asia/Jakarta')->subDays(2), 'ends_on' => now('Asia/Jakarta')->subDay()]);
        $this->post(route('assessment.store', $this->peer), $this->payload($period))->assertForbidden();
        $this->assertDatabaseCount('assessments', 0);
    }

    public function test_monitoring_progress_without_reminders_and_frozen_history_match_saved_reports(): void
    {
        $period = $this->open();
        $oldName = $this->peer->name;
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHas('success');
        $this->actingAs($this->admin)->get(route('admin.monitoring', ['period' => $period->id]))->assertOk()->assertViewHas('allTasks', fn ($tasks) => $tasks->count() === 2 && $tasks->where('completed', true)->count() === 1);
        // Kirim Pengingat dihapus dari lingkup: tidak ada tombol, route, maupun pesan di dashboard penilai.
        $this->get(route('admin.monitoring', ['period' => $period->id]))->assertDontSee('Kirim Pengingat')->assertDontSee('Pengingat Terakhir');
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.monitoring.remind'));
        $this->post('/admin/monitoring/'.$period->id.'/remind')->assertNotFound();
        $this->actingAs($this->peer)->get(route('dashboard'))->assertOk()->assertDontSee('Admin mengingatkan Anda');
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $this->peer->update(['name' => 'Nama Baru', 'department_id' => 2]);
        $this->actingAs($this->admin)->get(route('admin.summary', ['period' => $period->id, 'department' => 1]))->assertOk()->assertSee($oldName);
        $this->get(route('admin.summary', ['period' => $period->id, 'department' => 2]))->assertOk()->assertViewHas('summaries', fn ($rows) => $rows->isEmpty());
        $this->get(route('admin.history', ['employee' => $this->peer->id]))->assertRedirect(route('dashboard'));
    }

    public function test_monitoring_redesign_retains_scope_progress_and_filtered_group_details(): void
    {
        $period = $this->open();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('admin.monitoring', ['period' => $period->id]))->assertOk()
            ->assertSee('css/monitoring.css')->assertSee('Progres Periode')->assertSee('50%')
            ->assertSee('1 dari 2 tugas selesai')->assertSee('Kelompok Penilai')->assertSee('Skala Versi')
            ->assertSee('1 tertunda')->assertSee('Pegawai yang Dinilai')->assertSee('Progres per Bidang Penilai')
            ->assertSee('id="print-monitoring"', false)->assertSee('window.print()', false)
            ->assertSee('beforeprint')->assertSee('afterprint')
            ->assertSee('form="monitor-filters"', false)->assertDontSee('@endif');
        $response = $this->get(route('admin.monitoring', ['period' => $period->id, 'status' => 'completed', 'per_page' => 25]))->assertOk()
            ->assertSee('1 dari 2 tugas selesai')
            ->assertViewHas('groups', fn ($groups) => $groups->total() === 1 && $groups->first()['tasks']->every(fn ($task) => $task->completed))
            ->assertViewHas('scopedTasks', fn ($tasks) => $tasks->count() === 2);
        $this->assertSame(1, substr_count($response->getContent(), 'name="per_page"'));
        $this->get(route('admin.monitoring', ['period' => $period->id, 'q' => 'tidak-ada-target-unik']))->assertOk()
            ->assertSee('Tidak ada penilai yang sesuai.')->assertSee('1 dari 2 tugas selesai');
        $this->get(route('admin.monitoring', ['period' => $period->id, 'status' => 'pending']))->assertOk()
            ->assertViewHas('groups', fn ($groups) => $groups->total() === 1 && $groups->first()['tasks']->every(fn ($task) => !$task->completed));
    }

    public function test_monitoring_does_not_invent_legacy_task_progress(): void
    {
        $legacy = $this->draft('Arsip tanpa tugas');
        $legacy->update(['status' => 'archived', 'is_legacy' => true]);
        $this->actingAs($this->admin)->get(route('admin.monitoring', ['period' => $legacy->id]))->assertOk()
            ->assertSee('Target historis tidak tersedia')->assertSee('Arsip awal tidak memiliki target atau progres historis.')
            ->assertDontSee('<span>0%</span>', false)->assertDontSee('Kirim Pengingat');
    }

    public function test_exports_respect_filters_and_spreadsheet_formula_text_is_escaped(): void
    {
        $this->peer->update(['name' => '=2+2']);
        $period = $this->open();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHas('success');
        $csv = $this->actingAs($this->admin)->get(route('admin.summary.export', ['period' => $period->id, 'format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringContainsString('80', $csv);
        $this->get(route('admin.summary.export', ['period' => $period->id, 'format' => 'print']))->assertOk()->assertSee('=2+2')->assertSee('Nilai sementara');
        $csv = $this->get(route('admin.summary.export', ['period' => $period->id, 'department' => 2, 'format' => 'csv']))->streamedContent();
        $this->assertStringNotContainsString('=2+2', $csv);
    }
}
