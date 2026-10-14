<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Models\InstrumentVersion;
use App\Models\WorkUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InstrumentController extends Controller
{
    public function index()
    {
        return view('admin.instruments.index', ['instruments' => Instrument::with(['versions' => fn ($q) => $q->orderByDesc('number'), 'workUnit'])->orderBy('name')->get()]);
    }

    public function create()
    {
        return $this->form(new Instrument, new InstrumentVersion(['scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8]));
    }

    public function edit(InstrumentVersion $version)
    {
        abort_unless($version->status === 'draft', 403);

        return $this->form($version->instrument, $version);
    }

    private function form(Instrument $instrument, InstrumentVersion $version)
    {
        return view('admin.instruments.form', ['instrument' => $instrument, 'version' => $version, 'units' => WorkUnit::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new InstrumentVersion);
    }

    public function update(Request $request, InstrumentVersion $version)
    {
        return $this->save($request, $version);
    }

    private function save(Request $request, InstrumentVersion $version)
    {
        $data = $request->validate(['code' => ['required', 'regex:/^[A-Z0-9_-]+$/', 'max:40', Rule::unique('instruments')->ignore($version->instrument_id)], 'name' => 'required|string|max:150', 'description' => 'nullable|string|max:2000', 'work_unit_id' => 'nullable|exists:work_units,id',
            'instructions' => 'nullable|string|max:2000', 'scale_min' => 'required|integer|min:-1000|max:999', 'scale_max' => 'required|integer|gt:scale_min|max:1000',
            'low_boundary' => 'required|numeric|decimal:0,2|gte:scale_min|lte:scale_max', 'high_boundary' => 'required|numeric|decimal:0,2|gte:low_boundary|lte:scale_max',
            'questions' => 'required|array|min:1|max:100', 'questions.*.name' => 'required|string|max:255', 'questions.*.description' => 'nullable|string|max:1000', 'score_labels' => 'nullable|array', 'score_labels.*' => 'nullable|string|max:100']);
        DB::transaction(function () use ($data, $version) {
            if ($version->exists) {
                $version = InstrumentVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
                abort_unless($version->status === 'draft' && ! $version->periods()->exists(), 403);
                $instrument = $version->instrument;
            } else {
                $instrument = new Instrument;
            }
            if ($data['work_unit_id'] ?? null) {
                abort_unless(WorkUnit::findOrFail($data['work_unit_id'])->is_active, 422);
            }
            if ($instrument->exists && $instrument->versions()->where('status', 'published')->exists() && $instrument->work_unit_id != ($data['work_unit_id'] ?? null)) {
                throw ValidationException::withMessages(['work_unit_id' => 'Cakupan OPD instrumen terbit tidak dapat diubah. Buat instrumen baru.']);
            }
            $instrument->fill(['code' => $data['code'], 'name' => $data['name'], 'description' => $data['description'] ?? null, 'work_unit_id' => $data['work_unit_id'] ?? null])->save();
            foreach (array_keys($data['score_labels'] ?? []) as $score) {
                if (filter_var($score, FILTER_VALIDATE_INT) === false || $score < $data['scale_min'] || $score > $data['scale_max']) {
                    throw ValidationException::withMessages(['score_labels' => 'Label nilai berada di luar rentang.']);
                }
            }
            $version->fill(['instrument_id' => $instrument->id, 'number' => $version->number ?? 1, 'title' => $data['name'], 'instructions' => $data['instructions'] ?? null, 'scale_min' => $data['scale_min'], 'scale_max' => $data['scale_max'], 'low_boundary' => $data['low_boundary'], 'high_boundary' => $data['high_boundary'], 'score_labels' => $data['score_labels'] ?? null])->save();
            $version->questions()->delete();
            foreach ($data['questions'] as $index => $question) {
                $version->questions()->create(['name' => $question['name'], 'description' => $question['description'] ?? null, 'position' => $index + 1]);
            }
        }, 3);

        return to_route('admin.instruments.index')->with('success', 'Draft instrumen berhasil disimpan.');
    }

    public function publish(InstrumentVersion $version)
    {
        DB::transaction(function () use ($version) {
            $version = InstrumentVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
            abort_unless($version->status === 'draft' && $version->questions()->exists(), 422);
            $version->update(['status' => 'published']);
        });

        return to_route('admin.instruments.index')->with('success', 'Versi instrumen diterbitkan dan dikunci.');
    }

    public function clone(InstrumentVersion $version)
    {
        DB::transaction(function () use ($version) {
            $version = InstrumentVersion::with('questions')->whereKey($version->id)->lockForUpdate()->firstOrFail();
            $instrument = Instrument::whereKey($version->instrument_id)->lockForUpdate()->firstOrFail();
            $copy = $version->replicate(['conversion_multiplier']);
            $copy->number = $instrument->versions()->max('number') + 1;
            $copy->status = 'draft';
            $copy->save();
            foreach ($version->questions as $question) {
                $copy->questions()->create(['name' => $question->name, 'description' => $question->description, 'position' => $question->position]);
            }
        });

        return to_route('admin.instruments.index')->with('success', 'Draft versi baru dibuat.');
    }

    public function retire(InstrumentVersion $version)
    {
        DB::transaction(function () use ($version) {
            $version = InstrumentVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
            abort_unless($version->status === 'published', 422);
            $version->update(['status' => 'retired']);
        });

        return to_route('admin.instruments.index')->with('success', 'Versi dinonaktifkan untuk periode baru. Periode dan laporan lama tetap tersedia.');
    }

    public function status(Request $request, Instrument $instrument)
    {
        $data = $request->validate(['is_active' => 'required|boolean']);
        $instrument->update($data);

        return to_route('admin.instruments.index')->with('success', 'Status instrumen diperbarui.');
    }
}
