<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeImportController;
use App\Models\ActivityLog;
use App\Models\Aspect;
use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Instrument;
use App\Models\InstrumentVersion;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\PeriodWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Shuchkin\SimpleXLSXGen;
use Tests\TestCase;

class PrdImplementationTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private User $admin;

    private User $staff;

    private User $peer;

    private WorkUnit $unit;

    private WorkUnit $otherUnit;

    private Department $department;

    private Department $otherDepartment;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['opd_admin' => 0, 'kadis' => 1, 'kabid' => 2, 'staff' => 3, 'super_admin' => -1] as $code => $level) {
            Role::create(['code' => $code, 'name' => $code, 'level' => $level]);
        }
        $this->unit = WorkUnit::first();
        $this->otherUnit = WorkUnit::create(['code' => 'DISDIK', 'name' => 'Dinas Pendidikan', 'is_active' => true]);
        $this->department = Department::create(['name' => 'E-Government', 'code' => 'EGOV', 'work_unit_id' => $this->unit->id]);
        $this->otherDepartment = Department::create(['name' => 'Pendidikan Dasar', 'code' => 'DASAR', 'work_unit_id' => $this->otherUnit->id]);
        $this->super = $this->account('super_admin', null, null);
        $this->admin = $this->account('opd_admin', $this->unit, null);
        $this->staff = $this->account('staff', $this->unit, $this->department);
        $this->peer = $this->account('staff', $this->unit, $this->department);
        for ($i = 1; $i <= 10; $i++) {
            Aspect::create(['name' => 'Aspek awal '.$i, 'position' => $i]);
        }
        Storage::fake('local');
    }

    private function account(string $role, ?WorkUnit $unit, ?Department $department): User
    {
        return User::factory()->create(['role_id' => Role::where('code', $role)->value('id'), 'work_unit_id' => $unit?->id, 'department_id' => $department?->id]);
    }

    private function period(?WorkUnit $unit = null, ?InstrumentVersion $version = null, ?array $participants = null): AssessmentPeriod
    {
        $period = AssessmentPeriod::create(['name' => 'Periode '.$unit?->code, 'work_unit_id' => ($unit ?? $this->unit)->id,
            'instrument_version_id' => ($version ?? InstrumentVersion::first())->id,
            'starts_on' => now('Asia/Jakarta')->subDay(), 'ends_on' => now('Asia/Jakarta')->addDays(7)]);
        $period->participants()->sync($participants ?? [$this->staff->id, $this->peer->id]);
        app(PeriodWorkflow::class)->transition($period, 'open');

        return $period->fresh();
    }

    private function scores(AssessmentPeriod $period, int $score = 8): array
    {
        return ['period_id' => $period->id, 'version_id' => $period->instrument_version_id,
            'aspects' => $period->version->questions->pluck('id')->mapWithKeys(fn ($id) => [$id => $score])->all(), 'recommendation' => 1];
    }

    private function instrumentData(string $code = 'UJI'): array
    {
        return ['code' => $code, 'name' => 'Instrumen Lima', 'scale_min' => 1, 'scale_max' => 5, 'low_boundary' => 3, 'high_boundary' => 4,
            'score_labels' => ['1' => 'Buruk', '5' => 'Baik'], 'questions' => array_map(fn ($i) => ['name' => 'Pertanyaan '.$i], range(1, 5))];
    }

    public function test_instrument_workspace_disables_version_creation_and_category_configuration(): void
    {
        $this->actingAs($this->super)->post(route('admin.instruments.store'), $this->instrumentData('UI-TEST'))->assertSessionHasNoErrors();
        $instrument = Instrument::where('code', 'UI-TEST')->firstOrFail();
        $version = $instrument->versions()->firstOrFail();
        $query = ['instrument' => $instrument->id, 'version' => $version->id];
        $this->get(route('admin.instruments.index', $query))->assertOk()->assertSee('Template Instrumen')->assertSee('Edit Instrumen')->assertSee('Pertanyaan 5')
            ->assertViewHas('selectedVersion', fn ($selected) => $selected->is($version));
        $this->post(route('admin.instruments.publish', $version))->assertSessionHasNoErrors();
        // Terbit tetapi belum dipakai periode: masih dapat diedit.
        $this->get(route('admin.instruments.index', $query))->assertOk()->assertSee('Edit Instrumen')->assertSee('belum dipakai periode, masih dapat diedit')
            ->assertDontSee('Batas Kategori')->assertDontSee('id="instrument-version"', false)->assertDontSee('Versi Baru');
        $this->post(route('admin.instruments.clone', $version))->assertRedirect(route('admin.instruments.create'));
        $this->assertSame(1, $instrument->versions()->count());
        $this->assertSame('published', $version->fresh()->status);
        $this->assertSame(5, $version->questions()->count());
        $this->get(route('admin.instruments.create'))->assertOk()->assertDontSee('name="low_boundary"', false)->assertDontSee('name="high_boundary"', false);
        $this->get(route('admin.instruments.edit', $version))->assertOk()->assertSee('Simpan Perubahan');
        $this->get(route('admin.instruments.index', ['instrument' => $instrument->id, 'version' => 999999]))->assertOk();
        // Instrumen umum terlihat oleh Admin OPD, tetapi tanpa aksi pengelolaan.
        $this->actingAs($this->admin)->get(route('admin.instruments.index', $query))->assertOk()->assertSee('Instrumen umum &middot; hanya dapat dilihat', false)
            ->assertDontSee('Nonaktifkan untuk Periode Baru')->assertDontSee('Nonaktifkan Template');
        $this->post(route('admin.instruments.retire', $version))->assertForbidden();
    }

    public function test_management_pages_render_and_local_admin_cannot_manage_opd_itself(): void
    {
        $routes = ['admin.units.index', 'admin.instruments.index', 'admin.instruments.create',
            'admin.employees.index', 'admin.employees.create', 'admin.employees.import', 'admin.periods.index', 'admin.periods.create'];
        foreach ($routes as $route) {
            $this->actingAs($this->super)->get(route($route))->assertOk();
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
        $this->actingAs($this->super)->get(route('admin.units.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.units.create'))->assertForbidden();
        $this->post(route('admin.units.store'), [])->assertForbidden();
        $this->get(route('admin.units.edit', $this->unit))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertSee('Data Pegawai')->assertSee('<span>Bidang</span>', false)->assertDontSee('Tambah OPD');
        $this->actingAs($this->super)->get(route('dashboard'))->assertOk()->assertSee('Instrumen Penilaian')->assertSee('Perangkat Daerah');
    }

    public function test_instrument_can_be_saved_without_category_fields_and_ignores_category_overrides(): void
    {
        $data = $this->instrumentData('TANPA-KATEGORI');
        unset($data['low_boundary'], $data['high_boundary']);
        $this->actingAs($this->super)->post(route('admin.instruments.store'), $data)->assertSessionHasNoErrors();
        $version = Instrument::where('code', 'TANPA-KATEGORI')->firstOrFail()->versions()->firstOrFail();
        $this->assertSame(3.0, $version->low_boundary);
        $this->assertSame(4.0, $version->high_boundary);
        $this->put(route('admin.instruments.update', $version), [...$data, 'low_boundary' => -999, 'high_boundary' => 999])->assertSessionHasNoErrors();
        $this->assertSame(3.0, $version->fresh()->low_boundary);
        $this->assertSame(4.0, $version->fresh()->high_boundary);
        $this->assertSame(1, $version->instrument->versions()->count());
    }

    public function test_unit_directory_selects_one_opd_and_keeps_other_subunits_out_of_detail(): void
    {
        $this->actingAs($this->super)->get(route('admin.units.index', ['unit' => $this->otherUnit->id]))->assertOk()
            ->assertSee('Daftar OPD')->assertSee('unit-workspace')->assertSee($this->otherDepartment->name)
            ->assertDontSee($this->department->name)
            ->assertViewHas('selectedUnit', fn ($unit) => $unit->is($this->otherUnit));
        $this->getJson(route('admin.units.index', ['unit' => 999999]))->assertUnprocessable();
        $this->actingAs($this->admin)->get(route('admin.units.index', ['unit' => $this->otherUnit->id]))->assertForbidden();
    }

    public function test_employee_redesign_preserves_filters_and_pagination(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            $this->account('staff', $this->unit, $this->department)->update(['name' => sprintf('Pegawai UI %02d', $i)]);
        }
        $filters = ['q' => 'Pegawai UI', 'unit' => $this->unit->id, 'department' => $this->department->id, 'level' => 3, 'status' => 'active'];
        $this->actingAs($this->super)->get(route('admin.employees.index', $filters))->assertOk()
            ->assertSee('employee-directory')->assertSee('employee-pagination')->assertSee('Impor Excel')
            ->assertSee('id="unit"', false)->assertSee('id="department"', false)
            ->assertSee('id="level"', false)->assertSee('id="status"', false)
            ->assertViewHas('employees', fn ($rows) => $rows->total() === 18 && $rows->count() === 15 && $rows->hasMorePages());
        $this->get(route('admin.employees.index', [...$filters, 'page' => 2]))->assertOk()
            ->assertSee('Pegawai UI 18')->assertDontSee('Pegawai UI 01')
            ->assertViewHas('employees', fn ($rows) => $rows->currentPage() === 2 && $rows->count() === 3 && str_contains($rows->previousPageUrl(), 'level=3') && str_contains($rows->previousPageUrl(), 'q=Pegawai%20UI'));
    }

    public function test_local_admin_cannot_read_other_opd_pages_ids_exports_profiles_or_logo(): void
    {
        $a = $this->account('staff', $this->otherUnit, $this->otherDepartment);
        $b = $this->account('staff', $this->otherUnit, $this->otherDepartment);
        $period = $this->period($this->otherUnit, null, [$a->id, $b->id]);
        $this->actingAs($a)->post(route('assessment.store', $b), $this->scores($period))->assertSessionHas('success');
        foreach (['dashboard', 'admin.visualizations', 'admin.summary', 'admin.reports', 'admin.monitoring'] as $route) {
            $this->actingAs($this->admin)->get(route($route, ['unit' => $this->otherUnit->id]))->assertForbidden();
            $this->get(route($route, ['period' => $period->id]))->assertForbidden();
            if ($route === 'admin.reports') {
                $this->get(route($route))->assertRedirect(route('admin.summary'));
                $this->get(route('admin.summary', ['tab' => 'reports']))->assertOk()->assertDontSee($b->name)->assertDontSee($this->otherUnit->name);
            } else {
                $this->get(route($route))->assertOk()->assertDontSee($b->name)->assertDontSee($this->otherUnit->name);
            }
        }
        $this->get(route('admin.visualizations', ['employee' => $b->id]))->assertForbidden();
        $this->get(route('admin.summary', ['department' => $this->otherDepartment->id]))->assertForbidden();
        foreach (['csv', 'print'] as $format) {
            $this->get(route('admin.summary.export', ['period' => $period->id, 'format' => $format]))->assertForbidden();
        }
        $this->get(route('profile.show', $b))->assertForbidden();
        $this->get(route('profile.photo', $b))->assertForbidden();
        $this->get(route('organization.logo', $this->otherUnit))->assertForbidden();
        $this->assertFalse($this->staff->canEvaluate($b));
        $kadis = $this->account('kadis', $this->unit, null);
        $kabid = $this->account('kabid', $this->otherUnit, $this->otherDepartment);
        $this->assertFalse($kadis->canEvaluate($kabid));
    }

    public function test_dynamic_version_scale_questions_raw_mean_and_immutable_published_versions(): void
    {
        $this->actingAs($this->super)->post(route('admin.instruments.store'), $this->instrumentData())->assertSessionHasNoErrors();
        $version = Instrument::where('code', 'UJI')->firstOrFail()->versions()->first();
        $this->get(route('admin.instruments.edit', $version))->assertOk();
        $this->post(route('admin.instruments.publish', $version))->assertSessionHasNoErrors();
        // Terbit dan belum dipakai periode: diubah langsung, statusnya tetap terbit.
        $this->get(route('admin.instruments.edit', $version))->assertOk();
        $this->put(route('admin.instruments.update', $version), [...$this->instrumentData(), 'name' => 'Instrumen Uji Revisi'])->assertSessionHasNoErrors();
        $this->assertSame('published', $version->fresh()->status);
        $this->assertSame('Instrumen Uji Revisi', $version->fresh()->title);
        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'description' => 'Mengubah instrumen terbit UJI']);
        $period = $this->period(null, $version->fresh());
        // Sesudah dipakai periode, instrumen dikunci agar laporan tetap utuh.
        $this->get(route('admin.instruments.edit', $version))->assertForbidden();
        $this->put(route('admin.instruments.update', $version), $this->instrumentData())->assertForbidden();
        $this->get(route('admin.instruments.index', ['instrument' => $version->instrument_id]))->assertSee('Dikunci &middot; untuk perubahan, pakai Tambah Instrumen', false)->assertDontSee('Buat Instrumen Baru')->assertDontSee('>Edit Instrumen<', false)->assertSee('Sudah dipakai 1 periode');
        $this->actingAs($this->staff)->get(route('assessment.create', $this->peer))->assertOk()->assertSee('Pertanyaan 5')->assertDontSee('Aspek awal');
        $bad = $this->scores($period, 6);
        $this->postJson(route('assessment.store', $this->peer), $bad)->assertUnprocessable();
        $this->post(route('assessment.store', $this->peer), $this->scores($period, 4))->assertSessionHas('success');
        $this->assertDatabaseCount('assessment_details', 5);
        $this->actingAs($this->admin)->get(route('admin.visualizations', ['period' => $period->id, 'employee' => $this->peer->id]))->assertOk()
            ->assertSee('id="employee-radar-chart"', false)->assertViewHas('summaries', fn ($s) => $s->count() === 1 && $s[0]['average_score'] === 4.0 && $s[0]['final_score'] === null && $s[0]['aspects']->count() === 5);
        $oldIds = $version->questions->pluck('id')->all();
        $this->actingAs($this->super)->post(route('admin.instruments.clone', $version))->assertRedirect(route('admin.instruments.create'));
        $this->post(route('admin.instruments.store'), $this->instrumentData('PENGGANTI'))->assertSessionHasNoErrors();
        $copy = Instrument::where('code', 'PENGGANTI')->firstOrFail()->versions()->firstOrFail();
        $this->assertNotSame($version->instrument_id, $copy->instrument_id);
        $this->assertSame($oldIds, $version->fresh()->questions->pluck('id')->all());
        $this->assertSame(5, Assessment::first()->details()->count());
        $this->assertNull($copy->fresh()->conversion_multiplier);
    }

    public function test_different_opds_can_open_concurrently_but_not_two_periods_in_one_opd(): void
    {
        $first = $this->period();
        $a = $this->account('staff', $this->otherUnit, $this->otherDepartment);
        $b = $this->account('staff', $this->otherUnit, $this->otherDepartment);
        $second = $this->period($this->otherUnit, null, [$a->id, $b->id]);
        $this->assertSame($first->id, AssessmentPeriod::current($this->unit->id)->id);
        $this->assertSame($second->id, AssessmentPeriod::current($this->otherUnit->id)->id);
        $draft = AssessmentPeriod::create(['name' => 'Konflik', 'work_unit_id' => $this->unit->id, 'instrument_version_id' => 1, 'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString()]);
        $draft->participants()->sync([$this->staff->id, $this->peer->id]);
        $this->actingAs($this->super)->patchJson(route('admin.periods.transition', $draft), ['status' => 'open'])->assertUnprocessable();
        $this->actingAs($this->staff)->get(route('assessment.create', $b))->assertForbidden();
    }

    public function test_scale_boundaries_labels_and_opd_specific_instruments_are_validated(): void
    {
        $this->actingAs($this->super);
        $data = $this->instrumentData('OPD-SPECIFIC');
        $data['work_unit_id'] = $this->otherUnit->id;
        $this->postJson(route('admin.instruments.store'), array_replace($data, ['scale_max' => 1]))->assertUnprocessable();
        $this->postJson(route('admin.instruments.store'), array_replace($data, ['score_labels' => ['1.5' => 'Tidak sah']]))->assertUnprocessable();
        $this->assertDatabaseMissing('instruments', ['code' => 'OPD-SPECIFIC']);
        $this->post(route('admin.instruments.store'), array_replace($data, ['low_boundary' => 2.25]))->assertSessionHasNoErrors();
        $version = Instrument::where('code', 'OPD-SPECIFIC')->firstOrFail()->versions()->first();
        $this->assertSame(3.0, $version->low_boundary);
        $this->assertSame(4.0, $version->high_boundary);
        $this->post(route('admin.instruments.publish', $version))->assertSessionHasNoErrors();
        $this->postJson(route('admin.periods.store'), ['name' => 'Salah OPD', 'work_unit_id' => $this->unit->id, 'instrument_version_id' => $version->id, 'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString(), 'participants' => [$this->staff->id, $this->peer->id]])->assertUnprocessable();
    }

    public function test_monitoring_groups_evaluators_paginates_groups_and_filters_snapshot_level(): void
    {
        $participants = [$this->staff->id, $this->peer->id];
        for ($i = 0; $i < 10; $i++) {
            $participants[] = $this->account('staff', $this->unit, $this->department)->id;
        }
        $period = $this->period(null, null, $participants);
        $this->actingAs($this->admin)->get(route('admin.monitoring', ['period' => $period->id, 'per_page' => 10]))->assertOk()
            ->assertViewHas('groups', fn ($g) => $g->total() === 12 && $g->count() === 10 && $g[0]['tasks']->count() === 11)
            ->assertViewHas('scopedTasks', fn ($t) => $t->count() === 132);
        $this->get(route('admin.monitoring', ['period' => $period->id, 'page' => 2]))->assertOk()->assertViewHas('groups', fn ($g) => $g->count() === 2);
        $this->getJson(route('admin.monitoring', ['per_page' => 12]))->assertUnprocessable();
        $this->get(route('admin.monitoring', ['period' => $period->id, 'level' => 2]))->assertOk()->assertViewHas('groups', fn ($g) => $g->total() === 0);
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $this->staff->update(['role_id' => Role::where('code', 'kabid')->value('id')]);
        $this->get(route('admin.monitoring', ['period' => $period->id, 'level' => 3]))->assertViewHas('groups', fn ($g) => $g->total() === 12);
    }

    private function importFile(array $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('pegawai.xlsx', (string) SimpleXLSXGen::fromArray([EmployeeImportController::HEADERS, ...$rows]));
    }

    private function importRow(string $email = 'baru@example.com', string $nip = '001234567890123456'): array
    {
        return ['Pegawai Baru', '<raw>'.$nip.'</raw>', $email, $this->unit->code, $this->department->code, 'staff', 'aktif'];
    }

    public function test_import_preview_keeps_batch_context_and_recovers_from_expiry(): void
    {
        $preview = ['token' => 'synthetic-token', 'actor' => $this->super->id, 'unit' => $this->otherUnit->id,
            'mode' => 'update', 'expires' => now()->addMinute()->timestamp, 'rows' => [], 'valid' => true];
        $page = $this->actingAs($this->super)->withSession(['employee_import' => $preview])
            ->get(route('admin.employees.import'))->assertOk()->assertSee('Konteks Pratinjau')
            ->assertSee('Dinas Pendidikan')->assertSee('Perbarui Pegawai');
        $dom = new \DOMDocument;
        @$dom->loadHTML($page->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertSame((string) $this->otherUnit->id, $xpath->query('//select[@name="unit"]/option[@selected]')->item(0)?->getAttribute('value'));
        $this->assertSame('update', $xpath->query('//select[@name="mode"]/option[@selected]')->item(0)?->getAttribute('value'));
        $this->travel(61)->seconds();
        $this->get(route('admin.employees.import'))->assertOk()->assertSee('Pratinjau sudah kedaluwarsa')
            ->assertDontSee('Konfirmasi Impor');
        $this->post(route('admin.employees.confirm'), ['token' => $preview['token']])
            ->assertRedirect(route('admin.employees.import'))->assertSessionHasErrors('file')
            ->assertSessionMissing('employee_import');
    }

    public function test_local_admin_manages_only_own_unit(): void
    {
        $outsider = $this->account('staff', $this->otherUnit, $this->otherDepartment);
        $this->actingAs($this->admin);

        // Pegawai: hanya unit sendiri yang tampil dan dapat diubah.
        $this->get(route('admin.employees.index'))->assertOk()->assertSee($this->staff->name)->assertDontSee($outsider->name)
            ->assertSee('Data pegawai dan akun '.$this->admin->workUnit->name)->assertDontSee('dikelola BKPSDM');
        $this->get(route('admin.employees.import'))->assertOk()->assertDontSee('ditetapkan BKPSDM');
        $this->get(route('admin.employees.edit', $outsider))->assertForbidden();
        $this->get(route('admin.employees.edit', $this->super))->assertForbidden();
        $employee = ['name' => 'Pegawai Baru', 'email' => 'baru@example.test', 'password' => 'password123', 'password_confirmation' => 'password123',
            'role_id' => $this->staff->role_id, 'work_unit_id' => $this->unit->id, 'department_id' => $this->department->id, 'is_active' => true];
        $this->post(route('admin.employees.store'), $employee)->assertSessionHasNoErrors();
        $this->assertSame($this->unit->id, User::where('email', 'baru@example.test')->value('work_unit_id'));
        $this->post(route('admin.employees.store'), [...$employee, 'email' => 'lain@example.test', 'work_unit_id' => $this->otherUnit->id])->assertForbidden();
        $this->post(route('admin.employees.store'), [...$employee, 'email' => 'super@example.test', 'role_id' => $this->super->role_id])->assertForbidden();
        $this->put(route('admin.employees.update', $this->admin), [...$this->admin->only(['name', 'email', 'role_id', 'work_unit_id']), 'is_active' => false])
            ->assertForbidden(); // Akun admin hanya dikelola Super Admin.

        // Instrumen baru otomatis milik unit sendiri.
        $this->post(route('admin.instruments.store'), $this->instrumentData('LOKAL'))->assertSessionHasNoErrors();
        $this->assertSame($this->unit->id, Instrument::where('code', 'LOKAL')->value('work_unit_id'));
        $this->post(route('admin.instruments.store'), [...$this->instrumentData('LINTAS'), 'work_unit_id' => $this->otherUnit->id])->assertForbidden();

        // Periode dan subunit unit lain ditolak.
        $this->get(route('admin.periods.index', ['unit' => $this->otherUnit->id]))->assertForbidden();
        $this->post(route('admin.periods.store'), ['name' => 'Lintas', 'work_unit_id' => $this->otherUnit->id, 'instrument_version_id' => InstrumentVersion::first()->id,
            'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString(), 'participants' => [$outsider->id, $this->staff->id]])->assertForbidden();
        $this->post(route('admin.units.department', $this->unit), ['code' => 'BARU', 'name' => 'Bidang Baru', 'is_active' => true])->assertSessionHasNoErrors();
        $this->post(route('admin.units.department', $this->otherUnit), ['code' => 'BARU', 'name' => 'Bidang Lain', 'is_active' => true])->assertForbidden();
        $this->get(route('admin.units.index', ['unit' => $this->otherUnit->id]))->assertForbidden();
    }

    public function test_leader_reads_reports_of_own_unit_without_evaluator_identity(): void
    {
        $leader = $this->account('kadis', $this->unit, null);
        $period = $this->period(participants: [$this->staff->id, $this->peer->id, $leader->id]);
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->scores($period))->assertSessionHas('success');

        // Admin melihat rincian per penilai; Pimpinan hanya agregat.
        $this->actingAs($this->admin)->get(route('admin.summary', ['period' => $period->id]))->assertOk()->assertSee('report-identity-cell">Penilai</th>', false);
        $this->actingAs($leader)->get(route('admin.summary', ['period' => $period->id]))->assertOk()
            ->assertSee($this->peer->name)->assertDontSee('report-identity-cell">Penilai</th>', false)->assertSee('data-evaluator-identity-hidden', false);
        $this->get(route('admin.visualizations', ['period' => $period->id]))->assertOk();
        $this->get(route('admin.summary.export', ['period' => $period->id, 'format' => 'csv']))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee('Ringkasan Evaluasi')->assertSee('Tugas Penilaian')->assertSee('Laporan Penilaian');
        $this->get(route('assessment.index'))->assertOk();

        // Pimpinan tidak mengelola data dan tidak membaca unit lain.
        foreach (['admin.monitoring', 'admin.employees.index', 'admin.periods.index', 'admin.instruments.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('admin.summary', ['unit' => $this->otherUnit->id]))->assertForbidden();

        // Pegawai biasa tetap tanpa akses laporan.
        $this->actingAs($this->staff)->get(route('admin.summary'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Ringkasan Evaluasi');
    }

    public function test_activity_log_records_key_actions_without_assessment_content_and_is_scoped(): void
    {
        $period = $this->period();
        $this->post(route('login'), ['email' => $this->staff->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $this->staff->email, 'password' => 'password'])->assertRedirect();
        $this->post(route('assessment.store', $this->peer), $this->scores($period, 7))->assertSessionHas('success');
        $this->post(route('logout'));

        $failed = ActivityLog::where('action', 'login_failed')->firstOrFail();
        $this->assertNull($failed->user_id);
        $this->assertStringNotContainsString($this->staff->email, $failed->description);
        $this->assertSame($this->unit->id, $failed->work_unit_id);
        $submitted = ActivityLog::where('category', 'assessment')->firstOrFail();
        $this->assertSame($this->staff->id, $submitted->user_id);
        $this->assertStringNotContainsString($this->peer->name, $submitted->description);
        $this->assertSame('AssessmentPeriod', $submitted->subject_type);
        $this->assertTrue(ActivityLog::where('action', 'logout')->exists());

        // Admin OPD melihat log unitnya sendiri saja.
        $otherAdmin = $this->account('opd_admin', $this->otherUnit, null);
        $this->actingAs($otherAdmin)->post(route('admin.units.department', $this->otherUnit), ['code' => 'RAHASIA', 'name' => 'Bidang Unit Lain', 'is_active' => true]);
        $this->actingAs($this->admin)->get(route('admin.activity'))->assertOk()->assertSee('Mengirim penilaian pada periode')
            ->assertSee('data-log-action="auth.login_failed"', false)->assertDontSee('Bidang Unit Lain');
        $this->get(route('admin.activity', ['category' => 'auth']))->assertOk()->assertDontSee('Mengirim penilaian pada periode');
        $this->get(route('admin.activity', ['unit' => $this->otherUnit->id]))->assertForbidden();
        $this->actingAs($this->super)->get(route('admin.activity'))->assertOk()->assertSee('Bidang Unit Lain')->assertSee('Mengirim penilaian pada periode');

        foreach ([$this->staff, $this->account('kadis', $this->unit, null)] as $user) {
            $this->actingAs($user)->get(route('admin.activity'))->assertForbidden();
        }

        // Log bersifat append-only.
        $this->expectException(\LogicException::class);
        $failed->update(['description' => 'diubah']);
    }

    public function test_excel_export_matches_csv_content_and_never_stores_formulas(): void
    {
        $this->peer->update(['name' => '=HYPERLINK("http://contoh")']);
        $period = $this->period();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->scores($period, 7))->assertSessionHas('success');
        $this->actingAs($this->admin)->get(route('admin.summary', ['period' => $period->id]))->assertOk()->assertSee('Unduh Excel');

        $csv = $this->get(route('admin.summary.export', ['period' => $period->id, 'format' => 'csv']))->assertOk()->streamedContent();
        $csvRows = array_map('str_getcsv', array_filter(explode("\n", str_replace("\xEF\xBB\xBF", '', $csv))));
        $response = $this->get(route('admin.summary.export', ['period' => $period->id, 'format' => 'xlsx']))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $book = \Shuchkin\SimpleXLSX::parseData($response->getContent());
        $this->assertNotFalse($book);
        $xlsxRows = $book->rows();

        $normalize = fn ($v) => is_numeric($v) ? round((float) $v, 4) : ltrim((string) $v, "'");
        $this->assertCount(count($csvRows), $xlsxRows);
        foreach ($csvRows as $i => $row) {
            $this->assertSame(array_map($normalize, $row), array_map($normalize, array_pad($xlsxRows[$i], count($row), '')), 'Baris '.$i.' berbeda antara CSV dan Excel.');
        }
        // CSV diberi apostrof; Excel menyimpan teks mentah tanpa formula.
        $this->assertSame("'=HYPERLINK(\"http://contoh\")", $csvRows[1][4]);
        foreach ($book->rowsEx() as $row) {
            foreach ($row as $cell) {
                $this->assertEmpty($cell['f'] ?? null);
            }
        }
        $this->assertTrue(ActivityLog::where('description', 'like', 'Mengekspor rekap (XLSX)%')->exists());
    }

    public function test_local_admin_forbidden_page_has_safe_navigation(): void
    {
        $this->actingAs($this->admin)->get(route('admin.units.create'))->assertForbidden()
            ->assertSee('Akses tidak tersedia')->assertSee(route('dashboard'));
    }

    public function test_employee_profile_returns_to_filtered_management_without_external_redirects(): void
    {
        $filters = ['q' => 'Audit', 'page' => '2', 'url' => 'https://example.test'];
        $this->actingAs($this->super)->get(route('profile.show', ['user' => $this->staff, 'from' => 'employees', 'filters' => $filters]))
            ->assertOk()->assertViewHas('backUrl', route('admin.employees.index', ['q' => 'Audit', 'page' => '2']))
            ->assertViewHas('backLabel', 'Data Pegawai');
        $this->actingAs($this->admin)->get(route('profile.show', ['user' => $this->staff, 'from' => 'employees', 'filters' => $filters]))
            ->assertOk()->assertViewHas('backUrl', route('admin.summary'));
    }

    public function test_excel_import_previews_then_confirms_atomic_inactive_accounts_and_preserves_nip(): void
    {
        $this->actingAs($this->super)->get(route('admin.employees.template'))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => $this->importFile([$this->importRow()])])->assertSessionHasNoErrors()->assertRedirect(route('admin.employees.import'));
        $preview = session('employee_import');
        $this->assertTrue($preview['valid'], json_encode($preview['rows']));
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);
        $this->get(route('admin.employees.import'))->assertOk()->assertSee('Pratinjau 1 Baris');
        $this->post(route('admin.employees.confirm'), ['token' => $preview['token']])->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['email' => 'baru@example.com', 'nip' => '001234567890123456', 'work_unit_id' => $this->unit->id, 'is_active' => false]);
        $imported = User::where('email', 'baru@example.com')->firstOrFail();
        $activation = ['name' => $imported->name, 'email' => $imported->email, 'nip' => $imported->nip, 'role_id' => $imported->role_id, 'work_unit_id' => $imported->work_unit_id, 'department_id' => $imported->department_id, 'is_active' => true];
        $this->putJson(route('admin.employees.update', $imported), $activation)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->put(route('admin.employees.update', $imported), $activation + ['password' => 'initial-password-123', 'password_confirmation' => 'initial-password-123'])->assertSessionHasNoErrors();
        $this->assertFalse($imported->fresh()->requires_password_setup);
        $this->assertTrue($imported->fresh()->is_active);
        $this->post(route('admin.employees.confirm'), ['token' => $preview['token']])->assertStatus(419);
    }

    public function test_excel_rejects_duplicate_rows_and_revalidates_before_commit_without_partial_writes(): void
    {
        $this->actingAs($this->super)->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => $this->importFile([$this->importRow(), $this->importRow()])])->assertRedirect();
        $preview = session('employee_import');
        $this->assertFalse($preview['valid']);
        $this->post(route('admin.employees.confirm'), ['token' => $preview['token']])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);
        $rows = [$this->importRow(), $this->importRow('dua@example.com', '009876543210987654')];
        $this->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => $this->importFile($rows)])->assertRedirect();
        $preview = session('employee_import');
        $this->assertTrue($preview['valid']);
        $this->account('staff', $this->unit, $this->department)->update(['email' => 'dua@example.com']);
        $this->post(route('admin.employees.confirm'), ['token' => $preview['token']])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);
    }

    public function test_excel_disallows_elevated_roles_other_opds_numeric_nip_and_formulas(): void
    {
        $row = $this->importRow();
        $row[1] = 12345;
        $row[3] = $this->otherUnit->code;
        $row[5] = 'super_admin';
        $this->actingAs($this->super)->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => $this->importFile([$row])])->assertRedirect();
        $this->assertFalse(session('employee_import')['valid']);
        $this->assertGreaterThanOrEqual(3, count(session('employee_import')['rows'][0]['errors']));
        $row = $this->importRow();
        $row[0] = '<f>1+1</f>';
        $this->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => $this->importFile([$row])])->assertSessionHasErrors('file');
    }

    public function test_nip_is_unique_read_only_to_owner_hidden_from_peer_and_bio_removed(): void
    {
        $nip = '000123456789012345';
        $this->staff->update(['nip' => $nip]);
        $this->actingAs($this->staff)->get(route('profile.edit'))->assertOk()->assertSee($nip)->assertDontSee('name="nip"', false)->assertDontSee('Bio Singkat');
        $this->patch(route('profile.update'), ['nip' => '999', 'bio' => 'Not allowed'])->assertSessionHasNoErrors();
        $this->assertSame($nip, $this->staff->fresh()->nip);
        $this->assertNull($this->staff->fresh()->bio);
        $this->actingAs($this->peer)->get(route('profile.show', $this->staff))->assertOk()->assertDontSee($nip);
        $this->actingAs($this->admin)->get(route('profile.show', $this->staff))->assertOk()->assertSee($nip);
        $data = ['name' => $this->peer->name, 'email' => $this->peer->email, 'nip' => $nip, 'work_unit_id' => $this->unit->id, 'department_id' => $this->department->id, 'role_id' => $this->peer->role_id, 'is_active' => true];
        $this->actingAs($this->super)->putJson(route('admin.employees.update', $this->peer), $data)->assertUnprocessable()->assertJsonValidationErrors('nip');
    }

    public function test_history_lists_only_own_submissions_and_public_landing_has_no_data(): void
    {
        $period = $this->period();
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->scores($period))->assertSessionHas('success');

        // Penilai melihat kirimannya sebagai terkirim, tanpa tombol ubah.
        $this->actingAs($this->staff)->get(route('admin.history'))->assertRedirect(route('assessment.history'));
        $this->get(route('assessment.history'))->assertOk()->assertSee($this->peer->name)->assertSee('Terkirim')
            ->assertSee('data-history-status="sent"', false)->assertDontSee(route('assessment.create', $this->peer));
        $this->get(route('dashboard'))->assertSee('Riwayat Penilaian');

        // Pegawai yang dinilai hanya melihat tugasnya sendiri, bukan kiriman yang ditujukan kepadanya.
        $this->actingAs($this->peer)->get(route('assessment.history'))->assertOk()
            ->assertDontSee('data-history-status="sent"', false)->assertSee('data-history-status="pending"', false)->assertSee(route('assessment.create', $this->staff));
        $this->get(route('assessment.history', ['period' => 999999]))->assertForbidden();
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $this->get(route('assessment.history', ['period' => $period->id]))->assertOk()->assertSee('Tidak dikirim')
            ->assertSee('data-history-status="missed"', false)->assertDontSee(route('assessment.create', $this->staff));

        foreach ([$this->admin, $this->super] as $user) {
            $this->actingAs($user)->get(route('admin.history'))->assertRedirect(route('dashboard'));
            $this->get(route('assessment.history'))->assertForbidden();
            $this->get(route('dashboard'))->assertDontSee('Riwayat Penilaian');
        }
        $this->assertDatabaseCount('assessments', 1);
        $this->assertDatabaseCount('assessment_details', 10);
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Masuk dengan akun pegawai')->assertDontSee($this->staff->name)->assertDontSee('appSidebar')->assertDontSee('Register');
    }

    public function test_retiring_version_preserves_running_period_and_rejects_new_application(): void
    {
        $period = $this->period();
        $this->actingAs($this->super)->post(route('admin.instruments.retire', $period->version))->assertSessionHasNoErrors();
        $this->assertSame('retired', $period->version->fresh()->status);
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->scores($period))->assertSessionHas('success');
        $this->actingAs($this->super)->postJson(route('admin.periods.store'), ['name' => 'Not available', 'work_unit_id' => $this->unit->id, 'instrument_version_id' => $period->instrument_version_id, 'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString(), 'participants' => [$this->staff->id, $this->peer->id]])->assertUnprocessable();
        $this->get(route('admin.instruments.index'))->assertOk()->assertSee('Nonaktif / Dikunci');
    }

    public function test_historical_data_remains_owned_by_original_opd_after_employee_moves(): void
    {
        $period = $this->period();
        $oldName = $this->peer->name;
        $this->actingAs($this->staff)->post(route('assessment.store', $this->peer), $this->scores($period))->assertSessionHas('success');
        app(PeriodWorkflow::class)->transition($period, 'closed');
        $this->peer->update(['work_unit_id' => $this->otherUnit->id, 'department_id' => $this->otherDepartment->id, 'name' => 'Nama OPD Baru', 'nip' => '001111111111111111']);
        $this->actingAs($this->admin)->get(route('admin.visualizations', ['period' => $period->id, 'employee' => $this->peer->id]))->assertOk()->assertSee($oldName)->assertDontSee('Nama OPD Baru')->assertDontSee('001111111111111111');
        $otherAdmin = $this->account('opd_admin', $this->otherUnit, null);
        $this->actingAs($otherAdmin)->get(route('admin.summary', ['period' => $period->id]))->assertForbidden();
        $this->get(route('admin.summary'))->assertOk()->assertViewHas('summaries', fn ($s) => $s->isEmpty());
    }

    public function test_units_subunits_and_period_assignments_enforce_hierarchy_and_active_status(): void
    {
        $this->actingAs($this->super)->post(route('admin.units.store'), ['code' => 'BARU', 'name' => 'Perangkat Daerah Baru', 'is_active' => true])->assertSessionHasNoErrors();
        $unit = WorkUnit::where('code', 'BARU')->firstOrFail();
        $this->postJson(route('admin.units.store'), ['code' => 'BARU', 'name' => 'Duplikat', 'is_active' => true])->assertUnprocessable();
        $this->post(route('admin.units.department', $unit), ['code' => 'EGOV', 'name' => 'Subunit Baru', 'is_active' => true])->assertSessionHasNoErrors();
        $this->postJson(route('admin.units.department', $unit), ['code' => 'EGOV', 'name' => 'Duplikat', 'is_active' => true])->assertUnprocessable();
        $this->postJson(route('admin.units.department', $unit), ['id' => $this->department->id, 'code' => 'OTHER', 'name' => 'Bukan milik OPD', 'is_active' => true])->assertNotFound();
        $data = ['name' => 'Salah Bidang', 'email' => 'wrong@example.com', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123', 'work_unit_id' => $this->unit->id, 'department_id' => $this->otherDepartment->id, 'role_id' => $this->staff->role_id, 'is_active' => true];
        $this->postJson(route('admin.employees.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $period = $this->period();
        $this->putJson(route('admin.units.update', $this->unit), ['code' => $this->unit->code, 'name' => $this->unit->name, 'is_active' => false])->assertUnprocessable();
        $this->postJson(route('admin.units.department', $this->unit), ['id' => $this->department->id, 'code' => $this->department->code, 'name' => $this->department->name, 'is_active' => false])->assertUnprocessable();
        $otherAdmin = $this->account('opd_admin', $this->otherUnit, null);
        $this->actingAs($otherAdmin)->get(route('admin.monitoring', ['period' => $period->id]))->assertForbidden();
        $this->actingAs($this->admin)->patch(route('admin.instruments.status', Instrument::first()), ['is_active' => false])->assertForbidden();
    }

    public function test_import_update_preserves_password_and_batch_limits_never_truncate_silently(): void
    {
        $hash = $this->staff->password;
        $row = $this->importRow($this->staff->email);
        $row[0] = 'Nama dari Excel';
        $this->actingAs($this->super)->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'update', 'file' => $this->importFile([$row])])->assertSessionHasNoErrors();
        $preview = session('employee_import');
        $this->assertTrue($preview['valid']);
        $this->post(route('admin.employees.confirm'), ['token' => $preview['token']])->assertSessionHas('success');
        $this->assertSame($hash, $this->staff->fresh()->password);
        $this->assertSame('Nama dari Excel', $this->staff->fresh()->name);
        $this->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => $this->importFile(array_fill(0, 501, $this->importRow()))])->assertSessionHasErrors('file');
        $this->assertNull(session('employee_import'));
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);
        $this->post(route('admin.employees.preview'), ['unit' => $this->unit->id, 'mode' => 'create', 'file' => UploadedFile::fake()->create('large.xlsx', 2049)])->assertSessionHasErrors('file');
    }
}
