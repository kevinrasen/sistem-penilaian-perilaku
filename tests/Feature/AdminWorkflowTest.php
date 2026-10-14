<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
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
        $this->put(route('admin.periods.update', $period), ['name' => 'Changed', 'starts_on' => now()->toDateString(), 'ends_on' => now()->toDateString(), 'participants' => [$this->staff->id, $this->peer->id]])->assertForbidden();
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

    public function test_monitoring_reminders_and_frozen_history_match_saved_reports(): void
    {
        $period = $this->open();
        $oldName = $this->peer->name;
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->payload($period))->assertSessionHas('success');
        $this->actingAs($this->admin)->get(route('admin.monitoring', ['period' => $period->id]))->assertOk()->assertViewHas('allTasks', fn ($tasks) => $tasks->count() === 2 && $tasks->where('completed', true)->count() === 1);
        $this->post(route('admin.monitoring.remind', $period))->assertSessionHas('success');
        $this->assertSame(1, $period->tasks()->whereNotNull('reminded_at')->count());
        $this->actingAs($this->peer)->get(route('dashboard'))->assertSee('Admin mengingatkan Anda');
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $this->peer->update(['name' => 'Nama Baru', 'department_id' => 2]);
        $this->actingAs($this->admin)->get(route('admin.summary', ['period' => $period->id, 'department' => 1]))->assertOk()->assertSee($oldName);
        $this->get(route('admin.summary', ['period' => $period->id, 'department' => 2]))->assertOk()->assertViewHas('summaries', fn ($rows) => $rows->isEmpty());
        $this->get(route('admin.history', ['employee' => $this->peer->id]))->assertRedirect(route('dashboard'));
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
