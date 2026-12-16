<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AssessmentPeriod;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\EmployeeWriter;
use App\Services\OpdScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Shuchkin\SimpleXLSXGen;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class EmployeeImportController extends Controller
{
    public const HEADERS = ['nama', 'nip', 'email', 'kode_opd', 'kode_subunit', 'level_dinas', 'status_akun'];

    public function index(Request $request)
    {
        $preview = $request->session()->get('employee_import');

        return view('admin.employees.import', [
            'units' => WorkUnit::where('is_active', true)->when(app(OpdScope::class)->lockedUnitId(), fn ($q, $id) => $q->whereKey($id))->get(), 'preview' => $preview,
            'previewUnit' => $preview ? WorkUnit::find($preview['unit']) : null,
            'previewExpired' => $preview && $preview['expires'] < now()->timestamp,
        ]);
    }

    public function template()
    {
        return response((string) SimpleXLSXGen::fromArray([self::HEADERS]), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="template-pegawai.xlsx"']);
    }

    public function preview(Request $request)
    {
        $request->session()->forget('employee_import');
        $request->validate(['unit' => 'required|exists:work_units,id', 'mode' => 'required|in:create,update', 'file' => 'required|file|max:2048']);
        app(OpdScope::class)->authorizeUnit((int) $request->unit);
        if (strtolower($request->file('file')->getClientOriginalExtension()) !== 'xlsx') {
            throw ValidationException::withMessages(['file' => 'Gunakan file .xlsx.']);
        }
        $path = $request->file('file')->store('imports', 'local');
        abort_unless($path, 500);
        try {
            $process = new Process([PHP_BINARY, '-d', 'memory_limit=64M', base_path('app/Support/read_employee_xlsx.php'), Storage::disk('local')->path($path)]);
            $process->setTimeout(15);
            $process->run();
            if (! $process->isSuccessful()) {
                throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca. Gunakan satu sheet tanpa formula, maksimal 500 baris data.']);
            }
            $cells = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (ProcessTimedOutException|\JsonException $exception) {
            throw ValidationException::withMessages(['file' => 'File terlalu rumit atau tidak valid. Gunakan template dan unggah ulang.']);
        } finally {
            Storage::disk('local')->delete($path);
        }
        $headers = array_map(fn ($c) => (string) $c['value'], $cells[0] ?? []);
        if ($headers !== self::HEADERS) {
            throw ValidationException::withMessages(['file' => 'Header tidak sesuai template.']);
        }
        $rows = [];
        foreach (array_slice($cells, 1) as $index => $row) {
            $values = array_map(fn ($c) => trim((string) $c['value']), $row);
            if (! array_filter($values, fn ($v) => $v !== '')) {
                continue;
            }$rows[] = ['row' => $index + 2, 'data' => array_combine(self::HEADERS, array_pad(array_slice($values, 0, 7), 7, '')), 'numeric_nip' => isset($row[1]) && $row[1]['value'] !== '' && is_numeric($row[1]['value']) && ! in_array($row[1]['type'], ['s', 'inlineStr'], true)];
        }
        if (count($rows) === 0 || count($rows) > 500) {
            throw ValidationException::withMessages(['file' => 'Isi antara 1 dan 500 baris.']);
        }
        $preview = ['token' => Str::random(40), 'actor' => $request->user()->id, 'unit' => (int) $request->unit, 'mode' => $request->mode, 'expires' => now()->addMinutes(30)->timestamp, 'rows' => $rows];
        $preview = $this->validateRows($preview);
        $request->session()->put('employee_import', $preview);

        return to_route('admin.employees.import');
    }

    private function validateRows(array $preview): array
    {
        $unit = WorkUnit::findOrFail($preview['unit']);
        abort_unless($unit->is_active, 422);
        $emails = [];
        $nips = [];
        $validated = [];
        foreach ($preview['rows'] as $row) {
            $d = $row['data'];
            $errors = [];
            $email = strtolower($d['email']);
            $existing = User::where('email', $email)->first();
            $role = Role::where('code', strtolower($d['level_dinas']))->first();
            $dept = $d['kode_subunit'] !== '' ? $unit->departments()->where('code', $d['kode_subunit'])->first() : null;
            $data = ['name' => $d['nama'], 'email' => $email, 'nip' => $d['nip'] ?: null, 'role_id' => $role?->id, 'work_unit_id' => $unit->id, 'department_id' => $dept?->id, 'is_active' => $d['status_akun'] === 'aktif'];
            $validator = Validator::make($data, ['name' => 'required|string|max:150', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($existing?->id)], 'nip' => ['nullable', 'regex:/^[0-9]+$/', 'max:40', Rule::unique('users')->ignore($existing?->id)]]);
            $errors = $validator->errors()->all();
            if ($d['kode_opd'] !== $unit->code) {
                $errors[] = 'Kode OPD tidak sesuai tujuan.';
            }
            if (! $role || ! in_array($role->level, [1, 2, 3], true)) {
                $errors[] = 'Level dinas harus kadis, kabid, atau staff.';
            }
            if (in_array($role?->level, [2, 3], true) && (! $dept || ! $dept->is_active)) {
                $errors[] = 'Subunit wajib terdaftar dan aktif.';
            }
            if ($d['kode_subunit'] !== '' && (! $dept || ! $dept->is_active)) {
                $errors[] = 'Kode subunit tidak ditemukan.';
            }
            if (! in_array($d['status_akun'], ['aktif', 'nonaktif'], true)) {
                $errors[] = 'Status harus aktif atau nonaktif.';
            }
            if (isset($emails[$email])) {
                $errors[] = 'Email ganda dalam file.';
            }$emails[$email] = true;
            if ($d['nip'] !== '' && isset($nips[$d['nip']])) {
                $errors[] = 'NIP ganda dalam file.';
            }if ($d['nip'] !== '') {
                $nips[$d['nip']] = true;
            }
            if ($row['numeric_nip'] && $d['nip'] !== '') {
                $errors[] = 'Format sel NIP harus teks untuk menjaga digit.';
            }
            if (($preview['mode'] === 'create' && $existing) || ($preview['mode'] === 'update' && ! $existing)) {
                $errors[] = 'Akun tidak sesuai mode impor.';
            }
            if ($existing && ($existing->work_unit_id !== $unit->id || $existing->isMonitor())) {
                $errors[] = 'Akun bukan pegawai OPD tujuan.';
            }
            if ($existing?->requires_password_setup && $data['is_active']) {
                $errors[] = 'Tetapkan password awal melalui manajemen pegawai sebelum mengaktifkan akun hasil impor.';
            }
            if ($existing && ($existing->role_id != $data['role_id'] || $existing->department_id != $data['department_id']) && AssessmentPeriod::where('status', 'open')->whereHas('participants', fn ($q) => $q->where('users.id', $existing->id))->exists()) {
                $errors[] = 'Struktur pegawai terikat periode dibuka.';
            }
            if (! $existing) {
                $data['is_active'] = false;
            }
            $validated[] = array_replace($row, ['errors' => $errors, 'validated' => $data, 'id' => $existing?->id]);
        }
        $preview['rows'] = $validated;
        $preview['valid'] = collect($validated)->every(fn ($r) => count($r['errors']) === 0);

        return $preview;
    }

    public function confirm(Request $request, EmployeeWriter $writer)
    {
        $preview = $request->session()->get('employee_import');
        abort_unless($preview && $preview['actor'] === $request->user()->id && hash_equals($preview['token'], (string) $request->token), 419);
        app(OpdScope::class)->authorizeUnit($preview['unit']);
        if ($preview['expires'] < now()->timestamp) {
            $request->session()->forget('employee_import');

            return to_route('admin.employees.import')->withErrors(['file' => 'Pratinjau sudah kedaluwarsa. Unggah ulang file untuk membuat pratinjau baru.']);
        }
        DB::transaction(function () use ($preview, $writer) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            $preview = $this->validateRows($preview);
            abort_unless($preview['valid'], 422, 'Data berubah atau masih memiliki kesalahan. Unggah ulang untuk pratinjau.');
            foreach ($preview['rows'] as $row) {
                $user = $row['id'] ? User::findOrFail($row['id']) : new User;
                $data = $row['validated'];
                $isNew = ! $user->exists;
                if ($isNew) {
                    $data['password'] = Str::random(40);
                }
                $writer->save($user, $data);
                if ($isNew) {
                    $user->requires_password_setup = true;
                    $user->save();
                }
            }
        }, 3);
        $request->session()->forget('employee_import');
        ActivityLog::record('employee', 'imported', 'Mengimpor '.count($preview['rows']).' baris pegawai ('.($preview['mode'] === 'create' ? 'tambah' : 'perbarui').')', null, $preview['unit']);

        return to_route('admin.employees.index')->with('success', 'Impor selesai. Akun baru nonaktif sampai password awal ditetapkan admin.');
    }
}
