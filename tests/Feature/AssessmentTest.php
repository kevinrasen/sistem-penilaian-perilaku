<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\Assessment;
use App\Models\AssessmentDetail;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\VisualizationProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Admin', 'Kadis', 'Kabid', 'Pegawai'] as $level => $name) {
            Role::create(['name' => $name, 'level' => $level, 'code' => ['opd_admin', 'kadis', 'kabid', 'staff'][$level]]);
        }
        Department::create(['name' => 'Bidang A']);
        Department::create(['name' => 'Bidang B']);
        for ($i = 1; $i <= 10; $i++) {
            Aspect::create(['name' => 'Aspek '.$i]);
        }
        AssessmentPeriod::create(['name' => 'Periode Uji', 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay(), 'status' => 'open']);
    }

    private function employee(?int $level = 3, ?int $department = 1): User
    {
        $employee = User::factory()->create([
            'role_id' => $level === null ? null : Role::where('level', $level)->value('id'),
            'department_id' => $department,
        ]);
        $period = AssessmentPeriod::current();
        $users = User::with(['role', 'department'])->get();
        foreach ($users as $evaluator) {
            foreach ($users as $evaluatee) {
                if ($evaluator->canEvaluate($evaluatee)) {
                    $period->tasks()->firstOrCreate(['evaluator_id' => $evaluator->id, 'evaluatee_id' => $evaluatee->id], ['evaluator_name' => $evaluator->name, 'evaluatee_name' => $evaluatee->name, 'evaluator_department' => $evaluator->department?->name, 'evaluatee_department' => $evaluatee->department?->name, 'evaluatee_department_id' => $evaluatee->department_id]);
                }
            }
        }

        return $employee->fresh();
    }

    private function payload(): array
    {
        return ['period_id' => AssessmentPeriod::current()->id, 'version_id' => AssessmentPeriod::current()->instrument_version_id, 'aspects' => Aspect::pluck('id')->mapWithKeys(fn ($id) => [$id => 8])->all(), 'recommendation' => 1];
    }

    private function report(User $target, array $scores, bool $recommendation = true, ?AssessmentPeriod $period = null): Assessment
    {
        $report = Assessment::create([
            'assessment_period_id' => ($period ?? AssessmentPeriod::current())->id,
            'evaluator_id' => $this->employee()->id,
            'evaluatee_id' => $target->id,
            'recommendation_status' => $recommendation,
        ]);
        foreach ($scores as $aspectId => $score) {
            $report->details()->create(['aspect_id' => $aspectId, 'score' => $score]);
        }

        return $report;
    }

    public function test_visualization_compares_selected_employee_with_valid_period_reports(): void
    {
        $target = $this->employee();
        $other = $this->employee(3, 2);
        $ids = Aspect::pluck('id')->all();
        $this->report($target, array_fill_keys($ids, 8))->update(['department_id_snapshot' => 1]);
        $this->report($other, array_fill_keys($ids, 4), false)->update(['department_id_snapshot' => 2]);
        $this->report($target, [$ids[0] => 10])->update(['department_id_snapshot' => 1]);

        $this->actingAs($this->employee(0, null))
            ->get(route('admin.visualizations', ['employee' => $target->id, 'department' => 1]))
            ->assertOk()->assertSee('Rata-rata per Aspek')->assertSee('Tabel Rincian Skor per Aspek')
            ->assertDontSee('Spider Chart')->assertDontSee('Insight Utama')->assertDontSee('Sebaran Jawaban per Pertanyaan')
            ->assertViewHas('visualization', function ($data) {
                $this->assertEquals(8, $data['profile']['average']);
                $this->assertSame(1, $data['profile']['report_count']);
                $this->assertSame(1, $data['profile']['excluded_count']);
                $this->assertEquals(6, $data['benchmark']['average']);
                $this->assertSame(2, $data['benchmark']['report_count']);
                $this->assertTrue($data['balanced']);
                return true;
            });
    }

    public function test_visualization_shows_charts_for_the_unit_and_compares_one_employee_without_radar(): void
    {
        $target = $this->employee();
        $other = $this->employee(3, 2);
        $ids = Aspect::pluck('id')->all();
        $this->report($target, [$ids[0] => 9] + array_fill_keys($ids, 7))->update(['department_name' => 'Bidang A']);
        $this->report($other, array_fill_keys($ids, 4))->update(['department_name' => 'Bidang B']);
        $leader = $this->employee(1, null);
        $this->report($leader, array_fill_keys($ids, 10));
        $admin = $this->employee(0, null);

        $opd = $this->actingAs($admin)->get(route('admin.visualizations'))->assertOk();
        $this->assertMatchesRegularExpression('/viz-tab is-active"\s+aria-current="page"\s*><i class="bi bi-diagram-3/', $opd->getContent());
        $opd->assertSee('id="aspect-chart"', false)->assertSee('data-aspect-row="'.$ids[0].'"', false)
            ->assertSee('id="department-chart"', false)->assertDontSee('tanpa pimpinan')->assertDontSee(VisualizationProfile::NO_DEPARTMENT)
            ->assertSee('id="category-donut"', false)->assertSee('Komposisi Kategori Pegawai')->assertDontSee('data-aspect-delta', false)
            ->assertSee('Rata-rata seluruh bidang ('.number_format(((9 + 7 * (count($ids) - 1)) / count($ids) + 4) / 2, 2, ',', '.').')')
            ->assertDontSee('id="category-chart"', false)->assertDontSee('Tabel Rincian Skor per Aspek')
            ->assertSee('Pegawai Dinilai')
            ->assertDontSee('id="report-employee"', false)->assertDontSee('id="employee-list"', false)
            ->assertDontSee('id="employee-radar-chart"', false)->assertDontSee('Insight Utama')
            ->assertViewHas('departmentStats', fn ($stats) => $stats->sum('employee_count') === 3 && $stats->sum(fn ($d) => $d['bands']['low']) === 1);

        // Tab Per Pegawai: daftar pegawai, rata-rata tertinggi di atas, baris membuka grafik pegawai itu.
        $this->get(route('admin.visualizations', ['view' => 'pegawai']))->assertOk()
            ->assertViewHas('view', 'pegawai')->assertSee('id="employee-list"', false)
            ->assertSeeInOrder(['data-employee-row="'.$leader->id.'"', 'data-employee-row="'.$target->id.'"', 'data-employee-row="'.$other->id.'"'], false)
            ->assertSee('<option value="high" selected>Rata-rata tertinggi</option>', false)
            ->assertSee(VisualizationProfile::NO_DEPARTMENT)
            ->assertSee('view=pegawai&amp;employee='.$target->id, false)
            ->assertDontSee('id="aspect-chart"', false)->assertDontSee('id="department-chart"', false);
        $this->get(route('admin.visualizations', ['view' => 'lain']))->assertSessionHasErrors('view');

        // Satu pegawai: batang aspek dengan penanda rata-rata seluruh pegawai; grafik bidang dan daftar disembunyikan.
        $this->get(route('admin.visualizations', ['employee' => $target->id]))->assertOk()
            ->assertViewHas('view', 'pegawai')->assertSee('Kembali ke daftar pegawai')->assertSee('name="view" value="pegawai"', false)
            ->assertDontSee('id="report-department"', false)->assertDontSee('id="employee-list"', false)->assertSee('Tabel Rincian Skor per Aspek')
            ->assertSee('id="aspect-chart"', false)->assertSee('Rata-rata seluruh pegawai periode ini')
            ->assertDontSee('id="department-chart"', false)->assertDontSee('id="category-chart"', false)
            ->assertDontSee('id="employee-ranking"', false)->assertDontSee('id="employee-radar-chart"', false)
            ->assertSee('Rata-rata Seluruh Pegawai');
    }

    public function test_visualization_compares_with_the_previous_period_of_the_same_instrument_only(): void
    {
        $target = $this->employee();
        $ids = Aspect::pluck('id')->all();
        $current = AssessmentPeriod::current();
        $previous = AssessmentPeriod::create(['name' => 'Semester Sebelumnya', 'starts_on' => $current->starts_on->copy()->subMonths(6), 'ends_on' => $current->starts_on->copy()->subMonths(5),
            'status' => 'closed', 'work_unit_id' => $current->work_unit_id, 'instrument_version_id' => $current->instrument_version_id]);
        $this->report($target, array_fill_keys($ids, 8));
        $this->report($target, array_fill_keys($ids, 6), false, $previous);

        // Tab OPD & Bidang tidak memakai perbandingan periode.
        $this->actingAs($this->employee(0, null))->get(route('admin.visualizations', ['period' => $current->id]))->assertOk()
            ->assertViewHas('previousPeriod', null)->assertDontSee('viz-mark is-previous', false)->assertDontSee('▲ 2,00');

        $this->get(route('admin.visualizations', ['period' => $current->id, 'employee' => $target->id]))->assertOk()
            ->assertViewHas('previousPeriod', fn ($period) => $period?->is($previous))
            ->assertViewHas('previousProfile', fn ($profile) => (float) $profile['average'] === 6.0)
            ->assertSee('Semester Sebelumnya')->assertSee('▲ 2,00');

        // Versi instrumen berbeda: tidak dibandingkan.
        $otherVersion = $current->version->replicate();
        $otherVersion->number = $current->version->number + 1;
        $otherVersion->save();
        $previous->update(['instrument_version_id' => $otherVersion->id]);
        $this->get(route('admin.visualizations', ['period' => $current->id, 'employee' => $target->id]))->assertOk()
            ->assertViewHas('previousPeriod', null)->assertSee('Belum ada periode sebelumnya dengan instrumen yang sama');
    }

    public function test_zero_scale_starts_unselected_and_preserves_an_explicit_zero_after_validation(): void
    {
        $user = $this->employee();
        $target = $this->employee();
        AssessmentPeriod::current()->version->update(['scale_min' => 0]);
        $page = $this->actingAs($user)->get(route('assessment.create', $target))->assertOk()
            ->assertSee('js/assessment-submission.js', false)
            ->assertSee('id="assessment-submit-status"', false);
        $dom = new \DOMDocument;
        @$dom->loadHTML($page->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//input[@type="radio" and @checked]')->length);
        $id = Aspect::first()->id;
        $page = $this->withSession(['_old_input' => ['aspects' => [$id => '0'], 'recommendation' => '0']])
            ->get(route('assessment.create', $target))->assertOk();
        @$dom->loadHTML($page->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertSame(2, $xpath->query('//input[@type="radio" and @checked]')->length);
        $this->post(route('assessment.store', $target), [...$this->payload(), 'aspects' => array_fill_keys(Aspect::pluck('id')->all(), 0)])
            ->assertSessionHas('success');
        $this->assertSame(0, (int) AssessmentDetail::sum('score'));
        $this->assertDatabaseCount('assessment_details', 10);
    }

    public function test_assessment_groups_have_names_and_linked_validation_feedback(): void
    {
        $user = $this->employee();
        $target = $this->employee();
        $id = Aspect::first()->id;
        $this->actingAs($user)->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag([
            "aspects.$id" => 'Pilih nilai untuk aspek ini.',
        ]))])->get(route('assessment.create', $target))->assertOk()
            ->assertSee('<h1 class="h3 fw-bold mb-4">Form Penilaian Perilaku</h1>', false)
            ->assertSee('id="aspect-error-'.$id.'"', false)
            ->assertSee('aria-describedby="aspect-description-'.$id.' aspect-error-'.$id.'"', false)
            ->assertSee('<legend', false)->assertSee('Pilih nilai untuk aspek ini.');
    }

    public function test_individual_report_date_uses_wib_at_the_utc_day_boundary(): void
    {
        $target = $this->employee();
        $report = $this->report($target, $this->payload()['aspects']);
        $report->forceFill(['created_at' => '2026-11-12 20:30:00'])->save();
        $this->actingAs($this->employee(0, null))->get(route('admin.summary', ['tab' => 'reports']))
            ->assertOk()->assertSee('13 Nov 2026')->assertSee('Tanggal (WIB)');
    }

    public function test_admin_summary_averages_all_evaluators_and_separates_employees(): void
    {
        $target = $this->employee();
        $otherTarget = $this->employee();
        $this->report($target, $this->payload()['aspects']);
        $this->report($target, array_fill_keys(Aspect::pluck('id')->all(), 6), false);
        $this->report($otherTarget, array_fill_keys(Aspect::pluck('id')->all(), 10));

        $this->actingAs($this->employee(0, null))->get(route('admin.summary'))->assertOk()
            ->assertSee('Rumus dan aturan rekomendasi menunggu konfirmasi instansi.')
            ->assertViewHas('summaries', function ($summaries) use ($target, $otherTarget) {
                $summary = $summaries->first(fn ($row) => $row['employee']->is($target));
                $otherSummary = $summaries->first(fn ($row) => $row['employee']->is($otherTarget));

                return $summaries->count() === 2
                    && $summary['evaluator_count'] === 2
                    && $summary['average_score'] === 7.0
                    && $summary['final_score'] === 70.0
                    && $summary['recommendation_yes'] === 1
                    && $summary['recommendation_no'] === 1
                    && collect($summary['report_scores'])->sort()->values()->all() == [6, 8]
                    && $summary['aspects']->every(fn ($aspect) => $aspect['average_score'] === 7.0)
                    && $otherSummary['final_score'] === 100.0;
            });
        $this->assertDatabaseCount('assessments', 3);
        $this->assertDatabaseCount('assessment_details', 30);
    }

    public function test_summary_excludes_incomplete_and_duplicate_aspect_reports(): void
    {
        $target = $this->employee();
        $this->report($target, $this->payload()['aspects']);
        $this->report($target, array_slice($this->payload()['aspects'], 0, 9, true));
        $duplicateReport = $this->report($target, array_slice($this->payload()['aspects'], 0, 9, true));
        $duplicateReport->details()->create(['aspect_id' => Aspect::first()->id, 'score' => 8]);
        $badScores = $this->payload()['aspects'];
        $badScores[array_key_first($badScores)] = 11;
        $this->report($target, $badScores);

        $this->actingAs($this->employee(0, null))->get(route('admin.summary'))->assertOk()
            ->assertViewHas('summaries', fn ($summaries) => $summaries[0]['evaluator_count'] === 1
                && $summaries[0]['excluded_count'] === 3
                && $summaries[0]['final_score'] === 80.0
                && count($summaries[0]['report_scores']) === 1
                && $summaries[0]['recommendation_yes'] === 1);
    }

    public function test_summary_without_valid_reports_has_no_final_score(): void
    {
        $this->report($this->employee(), []);

        $this->actingAs($this->employee(0, null))->get(route('admin.summary'))->assertOk()
            ->assertViewHas('summaries', fn ($summaries) => $summaries[0]['evaluator_count'] === 0
                && $summaries[0]['excluded_count'] === 1
                && $summaries[0]['average_score'] === null
                && $summaries[0]['final_score'] === null);
    }

    public function test_summary_rounds_only_after_calculating_the_final_score(): void
    {
        $target = $this->employee();
        $scores = array_fill_keys(Aspect::pluck('id')->all(), 1);
        $this->report($target, $scores);
        $this->report($target, $scores);
        $scores[array_key_first($scores)] = 2;
        $this->report($target, $scores);

        $this->actingAs($this->employee(0, null))->get(route('admin.summary'))->assertOk()
            ->assertViewHas('summaries', fn ($summaries) => $summaries[0]['average_score'] === 1.03
                && $summaries[0]['final_score'] === 10.33);
    }

    public function test_question_chart_uses_individual_aspect_scores_from_complete_reports_only(): void
    {
        $target = $this->employee();
        $scores = $this->payload()['aspects'];
        $firstId = array_key_first($scores);
        $scores[$firstId] = 2;
        $this->report($target, $scores);
        $this->report($target, $this->payload()['aspects']);
        $this->report($target, [$firstId => 1]);
        $this->actingAs($this->employee(0))->get(route('admin.visualizations'))->assertOk()
            ->assertViewHas('chartEmployees', function ($employees) use ($firstId) {
                $aspect = $employees[0]['aspects']->firstWhere('id', $firstId);

                return $employees[0]['aspects']->count() === 10
                    && collect($aspect['scores'])->sort()->values()->all() === [2, 8]
                    && $aspect['average_score'] === 5.0;
            });
    }

    public function test_guests_cannot_open_or_submit_assessments(): void
    {
        $target = $this->employee();
        $this->get(route('assessment.create', $target))->assertRedirect(route('login'));
        $this->post(route('assessment.store', $target), $this->payload())->assertRedirect(route('login'));
        $this->assertDatabaseCount('assessments', 0);
    }

    public function test_report_ui_exposes_filter_context_table_semantics_and_neutral_invalid_scores(): void
    {
        $target = $this->employee();
        $valid = $this->report($target, $this->payload()['aspects']);
        $invalid = $this->report($target, [Aspect::first()->id => 10]);
        $this->actingAs($this->employee(0, null));
        $filters = ['employee' => $target->id, 'period' => AssessmentPeriod::current()->id];
        $this->get(route('admin.summary', $filters))->assertOk()
            ->assertSee('Pegawai: '.$target->name)
            ->assertSee('aria-labelledby="summary-heading"', false)
            ->assertSee('scope="row" class="report-identity-cell"', false)
            ->assertSee('scope="col"', false);
        $this->get(route('admin.summary', [...$filters, 'tab' => 'reports']))->assertOk()
            ->assertSee('Pegawai: '.$target->name)
            ->assertSee('aria-labelledby="assessment-reports-'.$target->id.'"', false)
            ->assertSee('Tinggi')->assertSee('Kategori sementara')
            ->assertSee('class="report-invalid"', false)
            ->assertSee('Laporan tidak valid')
            ->assertSee('aria-controls="detail-'.$valid->id.'"', false)
            ->assertSee('aria-controls="detail-'.$invalid->id.'"', false);
    }

    public function test_admin_pages_have_separate_content_and_urls(): void
    {
        $this->actingAs($this->employee(0, null));
        $this->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.admin')
            ->assertDontSee('id="employee-ranking"', false)
            ->assertDontSee('id="assessment-summary"', false)
            ->assertDontSee('id="assessment-reports"', false);
        // Tanpa laporan valid, halaman menampilkan kondisi kosong, bukan grafik bernilai nol.
        $this->get(route('admin.visualizations'))->assertOk()->assertViewIs('admin.visualizations')
            ->assertSee('Belum ada laporan valid untuk filter ini.')->assertDontSee('id="employee-ranking"', false)
            ->assertDontSee('id="assessment-summary"', false)
            ->assertDontSee('id="assessment-reports"', false);
        $this->get(route('admin.summary'))->assertOk()->assertViewIs('admin.summary')
            ->assertSee('id="assessment-summary"', false)
            ->assertDontSee('id="employee-ranking"', false);
        $this->get(route('admin.summary', ['tab' => 'reports']))->assertOk()->assertViewIs('admin.summary')
            ->assertSee('id="assessment-summary"', false)
            ->assertDontSee('name="tab"', false)->assertDontSee('reports-tabs');
        $filters = ['period' => AssessmentPeriod::current()->id, 'department' => 1, 'employee' => $this->employee()->id];
        $this->get(route('admin.reports', [...$filters, 'tab' => 'reports']))->assertRedirect(route('admin.summary', $filters));
        $this->get(route('admin.summary', [...$filters, 'tab' => 'reports']))->assertOk()
            ->assertSee('name="employee" value="'.$filters['employee'].'"', false)
            ->assertDontSee('Kesimpulan Hasil');
        $this->get(route('admin.summary', ['tab' => 'unknown']))->assertOk()->assertSee('id="assessment-summary"', false);
    }

    public function test_unified_reports_group_each_report_under_its_employee(): void
    {
        $first = $this->employee();
        $second = $this->employee();
        $firstReport = $this->report($first, $this->payload()['aspects']);
        $secondReport = $this->report($second, [Aspect::first()->id => 2]);
        $page = $this->actingAs($this->employee(0, null))->get(route('admin.summary'))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($page->getContent());
        $xpath = new \DOMXPath($dom);
        foreach ([$first->id => $firstReport->id, $second->id => $secondReport->id] as $employeeId => $reportId) {
            $this->assertSame(1, $xpath->query('//*[@id="summary-'.$employeeId.'"]//*[@aria-controls="detail-'.$reportId.'"]')->length);
        }
        $this->assertSame(0, $xpath->query('//*[@id="summary-'.$first->id.'"]//*[@aria-controls="detail-'.$secondReport->id.'"]')->length);
        $page->assertSee('Laporan tidak valid')->assertSee('id="report-download"', false)->assertSee('Excel (.xlsx)')->assertSee('CSV<small>', false)->assertSee('Cetak / Simpan PDF')->assertDontSee('Unduh CSV')->assertDontSee('reports-tabs');
    }

    public function test_admin_pages_reject_guests_and_non_admin_users(): void
    {
        foreach (['admin.visualizations', 'admin.summary', 'admin.reports'] as $page) {
            $this->get(route($page))->assertRedirect(route('login'));
        }
        $this->actingAs($this->employee());
        foreach (['admin.visualizations', 'admin.summary', 'admin.reports'] as $page) {
            $this->get(route($page))->assertForbidden();
        }
        $this->actingAs($this->employee(null))->get(route('admin.summary'))->assertForbidden();
    }

    public function test_employee_list_is_separate_from_the_dashboard(): void
    {
        $this->get(route('assessment.index'))->assertRedirect(route('login'));
        $this->actingAs($this->employee());
        $this->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.user')
            ->assertDontSee('id="employee-list"', false);
        $this->get(route('assessment.index'))->assertOk()->assertViewIs('assessment.index')
            ->assertSee('id="employee-list"', false);
        $this->actingAs($this->employee(0, null))->get(route('assessment.index'))->assertForbidden();
    }

    public function test_summary_preserves_the_selected_employee_without_a_low_report_threshold(): void
    {
        $target = $this->employee();
        $this->report($target, $this->payload()['aspects']);
        $this->actingAs($this->employee(0, null))
            ->get(route('admin.summary', ['employee' => $target->id]))
            ->assertOk()->assertViewHas('selectedEmployee', $target->id)->assertViewMissing('threshold')
            ->assertSee('class="employee-selected"', false)
            // Batas laporan rendah belum punya landasan teori, jadi tidak ditampilkan (D24).
            ->assertDontSee('Laporan di bawah batas')->assertDontSee('Batas laporan rendah')->assertDontSee('name="threshold"', false);
    }

    public static function forbiddenTargets(): array
    {
        return [
            'self' => [3, 3, 1, 1, true],
            'admin evaluator' => [0, 1, null, null, false],
            'admin target' => [1, 0, null, null, false],
            'two levels apart' => [3, 1, 1, null, false],
            'peer in another department' => [3, 3, 1, 2, false],
            'supervisor in another department' => [3, 2, 1, 2, false],
            'missing evaluator role' => [null, 3, 1, 1, false],
            'missing target role' => [3, null, 1, 1, false],
            'missing evaluator department' => [3, 3, null, 1, false],
            'missing target department' => [3, 3, 1, null, false],
        ];
    }

    #[DataProvider('forbiddenTargets')]
    public function test_forbidden_targets_are_blocked_on_get_and_post(?int $level, ?int $targetLevel, ?int $department, ?int $targetDepartment, bool $self): void
    {
        $user = $this->employee($level, $department);
        $target = $self ? $user : $this->employee($targetLevel, $targetDepartment);

        $this->actingAs($user)->get(route('assessment.create', $target))->assertForbidden();
        $this->post(route('assessment.store', $target), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('assessments', 0);
        $this->assertDatabaseCount('assessment_details', 0);
    }

    public static function allowedTargets(): array
    {
        return [
            'peer' => [3, 3, 1, 1],
            'supervisor' => [3, 2, 1, 1],
            'subordinate' => [2, 3, 1, 1],
            'kabid evaluates kadis' => [2, 1, 2, null],
            'kadis evaluates kabid' => [1, 2, null, 2],
        ];
    }

    #[DataProvider('allowedTargets')]
    public function test_allowed_targets_accept_complete_assessments(int $level, int $targetLevel, ?int $department, ?int $targetDepartment): void
    {
        $user = $this->employee($level, $department);
        $target = $this->employee($targetLevel, $targetDepartment);

        $this->actingAs($user)->get(route('assessment.create', $target))->assertOk();
        $this->post(route('assessment.store', $target), $this->payload())
            ->assertRedirect(route('dashboard'))->assertSessionHas('success');
        $this->assertDatabaseHas('assessments', ['evaluator_id' => $user->id, 'evaluatee_id' => $target->id]);
        $this->assertDatabaseCount('assessment_details', 10);
        $this->assertSame(80, (int) AssessmentDetail::sum('score'));
    }

    public function test_dashboard_uses_the_same_target_rules(): void
    {
        $user = $this->employee();
        $peer = $this->employee();
        $supervisor = $this->employee(2);
        $this->employee(3, 2);
        $this->employee(1, null);
        $this->employee(0, null);
        $this->employee(null);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertViewHas('evaluableUsers', fn ($users) => $users->pluck('id')->sort()->values()->all() === [$peer->id, $supervisor->id]);
    }

    public static function invalidPayloads(): array
    {
        return array_map(fn ($case) => [$case], [
            'missing', 'unknown', 'extra', 'empty', 'zero', 'eleven',
            'fraction', 'text', 'nested', 'recommendation', 'missing recommendation',
        ]);
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_payloads_save_nothing(string $case): void
    {
        $user = $this->employee();
        $target = $this->employee();
        $payload = $this->payload();
        $id = array_key_first($payload['aspects']);

        switch ($case) {
            case 'missing': unset($payload['aspects'][$id]);
                break;
            case 'unknown': unset($payload['aspects'][$id]);
                $payload['aspects'][999] = 8;
                break;
            case 'extra': $payload['aspects'][999] = 8;
                break;
            case 'empty': $payload['aspects'] = [];
                break;
            case 'zero': $payload['aspects'][$id] = 0;
                break;
            case 'eleven': $payload['aspects'][$id] = 11;
                break;
            case 'fraction': $payload['aspects'][$id] = 5.5;
                break;
            case 'text': $payload['aspects'][$id] = 'invalid';
                break;
            case 'nested': $payload['aspects'][$id] = [8];
                break;
            case 'recommendation': $payload['recommendation'] = 'yes';
                break;
            case 'missing recommendation': unset($payload['recommendation']);
                break;
        }

        $this->actingAs($user)->postJson(route('assessment.store', $target), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('assessments', 0);
        $this->assertDatabaseCount('assessment_details', 0);
    }

    public function test_repeat_submission_preserves_the_original_scores(): void
    {
        $user = $this->employee();
        $target = $this->employee();
        $this->actingAs($user)->post(route('assessment.store', $target), $this->payload());
        $payload = $this->payload();
        $payload['aspects'] = array_fill_keys(array_keys($payload['aspects']), 1);

        $this->get(route('assessment.create', $target))->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->post(route('assessment.store', $target), $payload)->assertRedirect(route('dashboard'))->assertSessionHas('error');
        $this->assertDatabaseCount('assessments', 1);
        $this->assertDatabaseCount('assessment_details', 10);
        $this->assertSame(80, (int) AssessmentDetail::sum('score'));
    }

    public function test_different_evaluators_can_assess_the_same_employee(): void
    {
        $target = $this->employee();
        foreach ([$this->employee(), $this->employee()] as $user) {
            $this->actingAs($user)->post(route('assessment.store', $target), $this->payload())->assertSessionHas('success');
        }
        $this->assertDatabaseCount('assessments', 2);
        $this->assertDatabaseCount('assessment_details', 20);
    }

    public function test_database_rejects_duplicate_evaluator_target_pairs(): void
    {
        $pair = ['evaluator_id' => $this->employee()->id, 'evaluatee_id' => $this->employee()->id];
        Assessment::create($pair);
        $this->expectException(UniqueConstraintViolationException::class);
        Assessment::create($pair);
    }

    public function test_detail_failure_rolls_back_the_entire_assessment(): void
    {
        $user = $this->employee();
        $target = $this->employee();
        $attempts = 0;
        AssessmentDetail::creating(function () use (&$attempts) {
            if (++$attempts === 2) {
                throw new RuntimeException('Simulated detail failure');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($user)->post(route('assessment.store', $target), $this->payload());
            $this->fail('Expected detail failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated detail failure', $exception->getMessage());
        } finally {
            AssessmentDetail::flushEventListeners();
        }
        $this->assertDatabaseCount('assessments', 0);
        $this->assertDatabaseCount('assessment_details', 0);
    }

    public function test_incomplete_aspect_configuration_blocks_form_and_submission(): void
    {
        $user = $this->employee();
        $target = $this->employee();
        Aspect::query()->delete();

        $this->actingAs($user)->get(route('assessment.create', $target))->assertStatus(503);
        $this->post(route('assessment.store', $target), $this->payload())->assertStatus(503);
        $this->assertDatabaseCount('assessments', 0);
    }
}
