<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Instrument;
use App\Models\InstrumentVersion;
use App\Models\WorkUnit;
use App\Services\OpdScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InstrumentController extends Controller
{
    public function __construct(private OpdScope $scope) {}

    public function index(Request $request)
    {
        $request->validate(['instrument' => 'nullable|integer|exists:instruments,id']);
        $locked = $this->scope->lockedUnitId();
        // Admin OPD melihat instrumen umum (semua OPD) dan instrumen unitnya; hanya yang terakhir dapat diubah.
        $instruments = Instrument::with(['versions' => fn ($q) => $q->with('questions')->withCount('periods')->orderByDesc('number'), 'workUnit'])
            ->when($locked, fn ($q, $id) => $q->where(fn ($q) => $q->whereNull('work_unit_id')->orWhere('work_unit_id', $id)))->orderBy('name')->get();
        abort_if($request->filled('instrument') && ! $instruments->contains('id', (int) $request->instrument), 403);
        $selectedInstrument = $request->filled('instrument') ? $instruments->firstWhere('id', (int) $request->instrument) : $instruments->first();
        $selectedVersion = $selectedInstrument?->versions->first();

        $canManage = $selectedInstrument && $request->user()->canManageInstrument($selectedInstrument);

        return view('admin.instruments.index', compact('instruments', 'selectedInstrument', 'selectedVersion', 'canManage'));
    }

    public function create()
    {
        return $this->form(new Instrument, new InstrumentVersion(['scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8]));
    }

    public function edit(InstrumentVersion $version)
    {
        $this->scope->authorizeInstrument($version->instrument);
        abort_unless($version->isEditable(), 403);

        return $this->form($version->instrument, $version);
    }

    private function form(Instrument $instrument, InstrumentVersion $version)
    {
        return view('admin.instruments.form', ['instrument' => $instrument, 'version' => $version, 'units' => WorkUnit::where('is_active', true)->when($this->scope->lockedUnitId(), fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new InstrumentVersion);
    }

    public function update(Request $request, InstrumentVersion $version)
    {
        $this->scope->authorizeInstrument($version->instrument);
        return $this->save($request, $version);
    }

    private function save(Request $request, InstrumentVersion $version)
    {
        $data = $request->validate(['code' => ['required', 'regex:/^[A-Z0-9_-]+$/', 'max:40', Rule::unique('instruments')->ignore($version->instrument_id)], 'name' => 'required|string|max:150', 'description' => 'nullable|string|max:2000', 'work_unit_id' => 'nullable|exists:work_units,id',
            'instructions' => 'nullable|string|max:2000', 'scale_min' => 'required|integer|min:-1000|max:999', 'scale_max' => 'required|integer|gt:scale_min|max:1000',
            'questions' => 'required|array|min:1|max:100', 'questions.*.name' => 'required|string|max:255', 'questions.*.description' => 'nullable|string|max:1000', 'score_labels' => 'nullable|array', 'score_labels.*' => 'nullable|string|max:100']);
        if ($locked = $this->scope->lockedUnitId()) {
            abort_if(($data['work_unit_id'] ?? null) && (int) $data['work_unit_id'] !== $locked, 403);
            $data['work_unit_id'] = $locked;
        }
        DB::transaction(function () use ($data, $version) {
            if ($version->exists) {
                $version = InstrumentVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
                // Draft, atau instrumen terbit yang belum dipakai periode mana pun; sesudah dipakai, laporan bergantung pada butirnya.
                abort_unless($version->isEditable(), 403);
                $instrument = $version->instrument;
            } else {
                $instrument = new Instrument;
            }
            // Keep legacy scoring compatible while category configuration is disabled.
            $data['low_boundary'] = max($data['scale_min'], min($data['scale_max'], $version->exists ? $version->low_boundary : $data['scale_max'] * 0.6));
            $data['high_boundary'] = max($data['low_boundary'], min($data['scale_max'], $version->exists ? $version->high_boundary : $data['scale_max'] * 0.8));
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

        $published = $version->exists && $version->status === 'published';
        $instrument = Instrument::where('code', $data['code'])->first();
        ActivityLog::record('instrument', $published ? 'updated' : 'saved', ($published ? 'Mengubah instrumen terbit ' : 'Menyimpan draft instrumen ').$data['code'], $instrument, $data['work_unit_id'] ?? null);

        return to_route('admin.instruments.index', ['instrument' => $instrument?->id])->with('success', $published ? 'Instrumen berhasil diperbarui.' : 'Draft instrumen berhasil disimpan.');
    }

    public function publish(InstrumentVersion $version)
    {
        $this->scope->authorizeInstrument($version->instrument);
        DB::transaction(function () use ($version) {
            $version = InstrumentVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
            abort_unless($version->status === 'draft' && $version->questions()->exists(), 422);
            $version->update(['status' => 'published']);
        });

        ActivityLog::record('instrument', 'published', 'Menerbitkan instrumen '.$version->instrument->code, $version->instrument, $version->instrument->work_unit_id);

        return to_route('admin.instruments.index')->with('success', 'Instrumen diterbitkan. Instrumen masih dapat diedit sampai dipakai periode penilaian.');
    }

    public function clone(InstrumentVersion $version)
    {
        return to_route('admin.instruments.create')->with('error', 'Fitur versi dinonaktifkan. Buat instrumen baru untuk perubahan.');
    }

    public function retire(InstrumentVersion $version)
    {
        $this->scope->authorizeInstrument($version->instrument);
        DB::transaction(function () use ($version) {
            $version = InstrumentVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
            abort_unless($version->status === 'published', 422);
            $version->update(['status' => 'retired']);
        });

        ActivityLog::record('instrument', 'retired', 'Menonaktifkan instrumen '.$version->instrument->code.' untuk periode baru', $version->instrument, $version->instrument->work_unit_id);

        return to_route('admin.instruments.index')->with('success', 'Versi dinonaktifkan untuk periode baru. Periode dan laporan lama tetap tersedia.');
    }

    public function status(Request $request, Instrument $instrument)
    {
        $this->scope->authorizeInstrument($instrument);
        $data = $request->validate(['is_active' => 'required|boolean']);
        $instrument->update($data);
        ActivityLog::record('instrument', 'status', ($data['is_active'] ? 'Mengaktifkan' : 'Menonaktifkan').' template instrumen '.$instrument->code, $instrument, $instrument->work_unit_id);

        return to_route('admin.instruments.index')->with('success', 'Status instrumen diperbarui.');
    }
}
