<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentTask;
use App\Models\InstrumentVersion;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\AssessmentCalculator;
use App\Services\AssessmentInsights;
use App\Services\OpdScope;
use App\Services\PeriodWorkflow;
use App\Services\VisualizationProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Shuchkin\SimpleXLSXGen;

class AssessmentController extends Controller
{
    public function dashboard(AssessmentCalculator $calculator)
    {
        if (auth()->user()->isMonitor()) {
            $data = $this->adminData($calculator);
            $data['dashboardEmployeeCount'] = User::whereIn('work_unit_id', $data['units']->pluck('id'))
                ->whereHas('role', fn ($query) => $query->whereIn('level', [1, 2, 3]))->count();
            $data['insights'] = $this->dashboardInsights($data);

            return view('dashboard.admin', $data);
        }

        $data = $this->employeeData();
        if (auth()->user()->canViewReports()) {
            // Pimpinan: ringkasan evaluasi agregat di bawah tugas penilaian.
            $data['leaderSummary'] = $this->adminData($calculator);
        }

        return view('dashboard.user', $data);
    }

    public function adminPage(AssessmentCalculator $calculator)
    {
        $data = $this->adminData($calculator);
        if (request()->routeIs('admin.reports')) {
            return redirect()->route('admin.summary', request()->except('tab'));
        }
        $page = match (request()->route()->getName()) {
            'admin.visualizations' => 'admin.visualizations','admin.summary' => 'admin.summary'
        };
        if ($page === 'admin.visualizations') {
            $periodReports = Assessment::with(['evaluatee', 'details'])->where('assessment_period_id', $data['selectedPeriod']?->id ?? 0)->get();
            $periodSummaries = $calculator->summarize($periodReports, $data['aspects'], $data['version']);
            request()->validate(['view' => 'nullable|in:opd,pegawai']);
            // Dua tab: ringkasan OPD/bidang dan per pegawai. Memilih satu pegawai selalu membuka tab Per Pegawai.
            $data['view'] = $data['selectedEmployee'] || request('view') === 'pegawai' ? 'pegawai' : 'opd';
            $profiles = app(VisualizationProfile::class);
            $data['visualization'] = $profiles->build($data['summaries'], $periodSummaries, $data['aspects'], $data['version'], (bool) ($data['selectedEmployee'] || request()->filled('department')));
            $data['departmentStats'] = $profiles->departments($data['summaries'], $data['version']);
            // Pembanding (hanya tampilan satu pegawai): periode sebelumnya di OPD yang sama dengan versi instrumen yang sama.
            $data['previousPeriod'] = $data['selectedEmployee'] ? $this->previousComparablePeriod($data['selectedPeriod']) : null;
            $data['previousProfile'] = null;
            if ($data['previousPeriod']) {
                $previousReports = Assessment::with(['evaluatee', 'details'])->where('assessment_period_id', $data['previousPeriod']->id)
                    ->when(request('department'), fn ($q, $id) => $q->where('department_id_snapshot', $id))
                    ->when($data['selectedEmployee'], fn ($q, $id) => $q->where('evaluatee_id', $id))->get();
                $previousSummaries = $calculator->summarize($previousReports, $data['aspects'], $data['version']);
                $data['previousProfile'] = $profiles->build($previousSummaries, $previousSummaries, $data['aspects'], $data['version'])['profile'];
            }
        }

        return view($page, $data);
    }

    private function previousComparablePeriod(?AssessmentPeriod $period): ?AssessmentPeriod
    {
        if (! $period || $period->is_legacy || ! $period->starts_on) {
            return null;
        }

        return AssessmentPeriod::where('work_unit_id', $period->work_unit_id)->where('instrument_version_id', $period->instrument_version_id)
            ->whereKeyNot($period->id)->where('is_legacy', false)->where('status', '!=', 'draft')
            ->where('starts_on', '<', $period->starts_on)->orderByDesc('starts_on')->orderByDesc('id')->first();
    }

    public function index()
    {
        abort_if(auth()->user()->isMonitor(), 403);

        return view('assessment.index', $this->employeeData());
    }

    private function adminData(AssessmentCalculator $calculator): array
    {
        $request = request();
        $scope = app(OpdScope::class);
        $unit = $scope->unitId($request);
        $periods = $scope->periods($unit);
        $selectedPeriod = $scope->selectedPeriod($request, $unit);
        $units = $scope->units();
        $departments = $scope->departments($selectedPeriod?->work_unit_id ?? $unit);
        $version = $selectedPeriod?->version ?? InstrumentVersion::with('questions')->whereHas('instrument', fn ($q) => $q->whereNull('work_unit_id'))->first();
        $request->validate(['department' => 'nullable|integer|exists:departments,id', 'employee' => 'nullable|integer|exists:users,id']);
        if ($request->filled('department')) {
            abort_unless($departments->contains('id', (int) $request->department), 403);
        }
        $periodReports = Assessment::where('assessment_period_id', $selectedPeriod?->id ?? 0);
        $historicalNames = (clone $periodReports)->orderBy('id')->get()->pluck('evaluatee_name', 'evaluatee_id');
        $employees = User::where(function ($q) use ($selectedPeriod, $unit, $historicalNames) {
            $q->where('work_unit_id', $selectedPeriod?->work_unit_id ?? $unit ?? 0)->whereHas('role', fn ($roles) => $roles->whereIn('level', [1, 2, 3]))->orWhereIn('id', $historicalNames->keys());
        })->orderBy('name')->get()->map(function ($employee) use ($historicalNames, $selectedPeriod, $unit) {
            if ($historicalNames->get($employee->id)) {
                $employee->name = $historicalNames[$employee->id];
            }
            if ($employee->work_unit_id !== ($selectedPeriod?->work_unit_id ?? $unit)) {
                $employee->nip = null;
            }

            return $employee;
        });
        $selectedEmployee = (int) $request->input('employee', 0);
        if ($selectedEmployee) {
            abort_unless($employees->contains('id', $selectedEmployee), 403);
        }
        $assessments = Assessment::with(['evaluator', 'evaluatee', 'details.aspect'])->where('assessment_period_id', $selectedPeriod?->id ?? 0)
            ->when($request->department, fn ($q, $id) => $q->where('department_id_snapshot', $id))->when($selectedEmployee, fn ($q, $id) => $q->where('evaluatee_id', $id))->latest()->get();
        $aspects = $version->questions;
        $summaries = $calculator->summarize($assessments, $aspects, $version);
        $chartEmployees = $summaries->map(fn ($s) => ['id' => $s['employee']->id, 'name' => $s['employee']->name, 'average' => $s['average_score'], 'scores' => $s['report_scores'], 'aspects' => $s['aspects']])->values();
        $progressTasks = $selectedPeriod ? app(PeriodWorkflow::class)->progress($selectedPeriod) : collect();
        if ($request->department) {
            $progressTasks = $progressTasks->where('evaluatee_department_id', (int) $request->department);
        }
        if ($selectedEmployee) {
            $progressTasks = $progressTasks->where('evaluatee_id', $selectedEmployee);
        }
        $expectedCounts = $progressTasks->countBy('evaluatee_id');
        $summaries = $summaries->map(fn ($summary) => [...$summary, 'insight' => app(AssessmentInsights::class)->forEmployee(
            $summary, $version,
            $selectedPeriod && ! $selectedPeriod->is_legacy ? (int) $expectedCounts->get($summary['employee']->id, 0) : null,
            in_array($selectedPeriod?->status, ['closed', 'archived'], true)
        )]);
        $unitSummaries = auth()->user()->isSuperAdmin() ? WorkUnit::with(['periods' => fn ($q) => $q->with('version')->withCount('tasks')->where('status', '!=', 'draft')->orderByDesc('id')])->orderBy('name')->get()->map(function ($workUnit) {
            $period = $workUnit->periods->firstWhere('status', 'open') ?? $workUnit->periods->first();
            $completed = $period && ! $period->is_legacy ? Assessment::where('assessment_period_id', $period->id)->whereHas('period.tasks', fn ($tasks) => $tasks->whereColumn('assessment_tasks.evaluator_id', 'assessments.evaluator_id')->whereColumn('assessment_tasks.evaluatee_id', 'assessments.evaluatee_id'))->count() : 0;

            return ['unit' => $workUnit, 'period' => $period, 'completed' => $completed];
        }) : collect();

        return compact('assessments', 'summaries', 'chartEmployees', 'aspects', 'periods', 'selectedPeriod', 'departments', 'units', 'version', 'selectedEmployee', 'employees', 'progressTasks', 'unitSummaries');
    }

    /** Angka ringkas untuk dashboard: progres per bidang dan sisa hari periode terpilih. */
    private function dashboardInsights(array $data): array
    {
        $tasks = $data['progressTasks'];
        $departmentProgress = $tasks->groupBy(fn ($task) => $task->evaluatee_department ?: 'Lintas Bidang')
            ->map(fn ($group, $name) => ['name' => $name, 'done' => $group->where('completed', true)->count(), 'total' => $group->count()])
            ->sortBy('name')->values();

        $period = $data['selectedPeriod'];
        $daysLeft = $period && $period->status === 'open'
            ? max(0, (int) now('Asia/Jakarta')->startOfDay()->diffInDays($period->ends_on->copy()->startOfDay(), false))
            : null;

        return compact('departmentProgress', 'daysLeft');
    }

    private function employeeData(): array
    {
        $user = auth()->user();
        $period = AssessmentPeriod::current($user->work_unit_id);
        $tasks = $period ? $period->tasks()->where('evaluator_id', $user->id)->get() : collect();
        $evaluableUsers = User::with(['role', 'department'])->where('work_unit_id', $user->work_unit_id)->whereIn('id', $tasks->pluck('evaluatee_id'))->get()->filter(fn ($target) => $user->canEvaluate($target));
        $myAssessments = Assessment::where('assessment_period_id', $period?->id ?? 0)->where('evaluator_id', $user->id)->pluck('evaluatee_id')->all();

        return compact('period', 'evaluableUsers', 'myAssessments');
    }

    private function assignedPeriod(User $target): AssessmentPeriod
    {
        $user = auth()->user();
        abort_unless($user->canEvaluate($target), 403);
        $period = AssessmentPeriod::current($user->work_unit_id);
        abort_unless($period && $period->tasks()->where('evaluator_id', $user->id)->where('evaluatee_id', $target->id)->exists(), 403, 'Tidak ada tugas penilaian yang berlangsung.');

        return $period;
    }

    private function exists(AssessmentPeriod $period, User $target): bool
    {
        return Assessment::where('assessment_period_id', $period->id)->where('evaluator_id', auth()->id())->where('evaluatee_id', $target->id)->exists();
    }

    public function create(User $target)
    {
        $period = $this->assignedPeriod($target);
        if ($this->exists($period, $target)) {
            return to_route('dashboard')->with('error', 'Anda sudah menilai pegawai ini.');
        }
        $aspects = $period->version->questions;
        $version = $period->version;
        abort_unless($aspects->isNotEmpty(), 503);

        return view('assessment.form', compact('target', 'period', 'aspects', 'version'));
    }

    public function store(Request $request, User $target)
    {
        $period = $this->assignedPeriod($target);
        $version = $period->version;
        $ids = $version->questions->pluck('id')->all();
        abort_unless(count($ids) > 0, 503);
        $request->validate(['period_id' => ['required', 'integer', Rule::in([$period->id])], 'version_id' => ['required', 'integer', Rule::in([$version->id])]]);
        if ($this->exists($period, $target)) {
            return to_route('dashboard')->with('error', 'Anda sudah menilai pegawai ini.');
        }
        $rule = 'required|integer|min:'.$version->scale_min.'|max:'.$version->scale_max;
        $rules = ['aspects' => ['required', 'array:'.implode(',', $ids), 'size:'.count($ids)], 'recommendation' => 'required|boolean'];
        foreach ($ids as $id) {
            $rules['aspects.'.$id] = $rule;
        }
        $data = $request->validate($rules);
        try {
            DB::transaction(function () use ($period, $target, $data) {
                WorkUnit::whereKey($period->work_unit_id)->lockForUpdate()->firstOrFail();
                $period = AssessmentPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
                $user = auth()->user()->fresh();
                $target = $target->fresh();
                abort_unless($period->acceptsSubmissions() && $user->canEvaluate($target), 403);
                $task = $period->tasks()->where('evaluator_id', $user->id)->where('evaluatee_id', $target->id)->firstOrFail();
                $assessment = Assessment::create(['assessment_period_id' => $period->id, 'evaluator_id' => $user->id, 'evaluatee_id' => $target->id, 'recommendation_status' => $data['recommendation'],
                    'evaluator_name' => $task->evaluator_name, 'evaluatee_name' => $task->evaluatee_name, 'department_name' => $task->evaluatee_department, 'department_id_snapshot' => $task->evaluatee_department_id]);
                foreach ($data['aspects'] as $id => $score) {
                    $assessment->details()->create(['aspect_id' => $id, 'score' => $score]);
                }
                // Tanpa target dan skor agar log tidak membuka isi penilaian.
                ActivityLog::record('assessment', 'submitted', 'Mengirim penilaian pada periode '.$period->name, $period, $period->work_unit_id);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (! $this->exists($period, $target)) {
                throw $e;
            }

            return to_route('dashboard')->with('error', 'Anda sudah menilai pegawai ini.');
        }

        return to_route('dashboard')->with('success', 'Penilaian berhasil disimpan!');
    }

    /** Alamat lama: pegawai diarahkan ke riwayat miliknya, admin ke dashboard. */
    public function legacyHistory()
    {
        return auth()->user()->isMonitor() ? to_route('dashboard') : to_route('assessment.history');
    }

    /** Riwayat kiriman milik pengguna sendiri; tidak menampilkan siapa yang menilai pengguna. */
    public function history(Request $request)
    {
        $user = $request->user();
        abort_if($user->isMonitor(), 403);
        $tasks = AssessmentTask::with('period')->where('evaluator_id', $user->id)
            ->whereHas('period', fn ($q) => $q->where('status', '!=', 'draft'))->get();
        $assessments = Assessment::with(['period', 'details', 'evaluatee'])->where('evaluator_id', $user->id)->get()
            ->keyBy(fn ($a) => $a->assessment_period_id.'-'.$a->evaluatee_id);

        $rows = $tasks->map(fn ($task) => [
            'period' => $task->period,
            'target' => $task->evaluatee_name,
            'target_id' => $task->evaluatee_id,
            'department' => $task->evaluatee_department,
            'assessment' => $assessments->get($task->assessment_period_id.'-'.$task->evaluatee_id),
        ]);
        // Kiriman lama (periode warisan) yang tidak memiliki tugas tetap ditampilkan.
        $taskKeys = $tasks->map(fn ($t) => $t->assessment_period_id.'-'.$t->evaluatee_id)->flip();
        $rows = $rows->concat($assessments->reject(fn ($a, $key) => $taskKeys->has($key))->map(fn ($a) => [
            'period' => $a->period,
            'target' => $a->evaluatee_name ?? $a->evaluatee?->name,
            'target_id' => $a->evaluatee_id,
            'department' => $a->department_name,
            'assessment' => $a,
        ])->values());

        $periods = $rows->pluck('period')->unique('id')->sortByDesc('id')->values();
        $request->validate(['period' => 'nullable|integer']);
        if ($request->filled('period')) {
            abort_unless($periods->contains('id', (int) $request->period), 403);
            $rows = $rows->where('period.id', (int) $request->period);
        }
        $rows = $rows->map(function ($row) {
            $assessment = $row['assessment'];
            $row['status'] = $assessment ? 'sent' : ($row['period']->acceptsSubmissions() ? 'pending' : 'missed');
            $row['average'] = $assessment && $assessment->details->isNotEmpty() ? $assessment->details->avg('score') : null;

            return $row;
        })->sortBy([fn ($a, $b) => $b['period']->id <=> $a['period']->id, fn ($a, $b) => strcmp((string) $a['target'], (string) $b['target'])])->values();

        return view('assessment.history', compact('rows', 'periods'));
    }

    public function export(Request $request, AssessmentCalculator $calculator)
    {
        $request->validate(['format' => 'required|in:csv,xlsx,print']);
        $data = $this->adminData($calculator);
        ActivityLog::record('report', 'exported', 'Mengekspor rekap ('.strtoupper($request->format).') periode '.($data['selectedPeriod']?->name ?? '-'), $data['selectedPeriod'], $data['selectedPeriod']?->work_unit_id);
        if ($request->format === 'print') {
            return view('admin.print-summary', $data);
        }
        // CSV dan Excel memakai baris yang sama agar isi antarformat konsisten.
        $rows = [['OPD', 'Periode', 'Instrumen', 'Skala', 'Pegawai', 'Bidang', 'Penilai Valid', 'Dikecualikan', 'Rata-rata', $data['version']->conversion_multiplier ? 'Nilai Sementara /100' : 'Konversi Belum Ditetapkan', 'Ya', 'Tidak', ...$data['aspects']->pluck('name')->all()]];
        foreach ($data['summaries'] as $s) {
            $rows[] = [$data['selectedPeriod']?->workUnit->name, $data['selectedPeriod']?->name, $data['version']->title, $data['version']->scale_min.'-'.$data['version']->scale_max, $s['employee']->name, $s['department_name'], $s['evaluator_count'], $s['excluded_count'], $s['average_score'], $s['final_score'], $s['recommendation_yes'], $s['recommendation_no'], ...$s['aspects']->pluck('average_score')->all()];
        }
        $filename = 'rekap-penilaian-'.($data['selectedPeriod']?->id ?? 'kosong');
        if ($request->format === 'xlsx') {
            // Awalan "\0" membuat SimpleXLSXGen menyimpan teks mentah, sehingga tidak pernah dibaca sebagai formula.
            $cells = array_map(fn ($row) => array_map(fn ($v) => is_string($v) ? "\0".$v : $v, $row), $rows);

            return response((string) SimpleXLSXGen::fromArray($cells, 'Rekap'), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
            ]);
        }

        // CSV: cegah formula injection ketika berkas dibuka di aplikasi spreadsheet.
        $safe = fn ($v) => is_string($v) && preg_match('/^[\\s]*[=+@-]/u', $v) ? "'".$v : $v;
        $rows = array_map(fn ($row) => array_map($safe, $row), $rows);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
