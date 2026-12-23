<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\EmployeeWriter;
use App\Services\IdentityPhoto;
use App\Services\OpdScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function __construct(private OpdScope $scope) {}

    public function index(Request $request)
    {
        $locked = $this->scope->lockedUnitId();
        $f = $request->validate(['q' => 'nullable|string|max:100', 'unit' => 'nullable|exists:work_units,id', 'department' => 'nullable|exists:departments,id', 'level' => 'nullable|in:1,2,3', 'status' => 'nullable|in:active,inactive']);
        $employees = User::with(['role', 'department', 'workUnit'])->when($locked, fn ($q, $id) => $q->where('work_unit_id', $id))->when($f['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')->orWhere('nip', 'like', '%'.$term.'%')))
            ->when($f['unit'] ?? null, fn ($q, $id) => $q->where('work_unit_id', $id))->when($f['department'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($f['level'] ?? null, fn ($q, $level) => $q->whereHas('role', fn ($q) => $q->where('level', $level)))
            ->when($f['status'] ?? null, fn ($q, $status) => $q->where('is_active', $status === 'active'))->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.employees.index', ['employees' => $employees, 'departments' => Department::with('workUnit')->when($locked, fn ($q, $id) => $q->where('work_unit_id', $id))->orderBy('name')->get(), 'units' => $this->scope->units()]);
    }

    public function create()
    {
        return $this->form(new User);
    }

    public function edit(User $user)
    {
        $this->scope->authorizeEmployee($user);

        return $this->form($user);
    }

    private function form(User $user)
    {
        $locked = $this->scope->lockedUnitId();

        return view('admin.employees.form', ['employee' => $user,
            'roles' => Role::when($locked, fn ($q) => $q->whereNotIn('code', ['super_admin', 'opd_admin']))->orderBy('level')->get(),
            'departments' => Department::where('is_active', true)->when($locked, fn ($q, $id) => $q->where('work_unit_id', $id))->orderBy('name')->get(),
            'units' => WorkUnit::where('is_active', true)->when($locked, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get()]);
    }

    public function store(Request $request, EmployeeWriter $writer)
    {
        return $this->save($request, new User, $writer);
    }

    public function update(Request $request, User $user, EmployeeWriter $writer)
    {
        $this->scope->authorizeEmployee($user);

        return $this->save($request, $user, $writer);
    }

    private function save(Request $request, User $user, EmployeeWriter $writer)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'nip' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'max:40', Rule::unique('users')->ignore($user->id)],
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096', 'remove_photo' => 'sometimes|boolean',
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:128', 'confirmed'], 'role_id' => 'required|exists:roles,id', 'work_unit_id' => 'nullable|exists:work_units,id', 'department_id' => 'nullable|exists:departments,id', 'is_active' => 'required|boolean']);
        if ($locked = $this->scope->lockedUnitId()) {
            // Admin OPD tidak dapat memindahkan pegawai ke OPD lain atau memberi peran admin (Admin OPD/Super Admin).
            abort_if(in_array(Role::whereKey($data['role_id'])->value('code'), ['super_admin', 'opd_admin'], true), 403);
            abort_if(($data['work_unit_id'] ?? null) && (int) $data['work_unit_id'] !== $locked, 403);
            $data['work_unit_id'] = $locked;
        }
        $isNew = ! $user->exists;
        $before = $isNew ? null : $this->snapshot($user);
        app(IdentityPhoto::class)->save($user, $request->file('photo'), $request->boolean('remove_photo'), 'photo_path', 'profile-photos', function () use ($user, $data, $writer) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            $writer->save($user,$data);
        });
        $this->logAccountChanges($user, $before, $this->snapshot($user->fresh()), ! empty($data['password']));

        return to_route('admin.employees.index')->with('success','Data pegawai berhasil disimpan.');
    }

    /** Nilai akun yang dapat dibaca manusia, untuk log sebelum -> sesudah. Kata sandi sengaja tidak ikut. */
    private function snapshot(User $user): array
    {
        $user->loadMissing(['role', 'workUnit', 'department']);

        return ['name' => $user->name, 'email' => $user->email, 'nip' => $user->nip, 'role' => $user->role?->name,
            'work_unit' => $user->workUnit?->name, 'department' => $user->department?->name, 'is_active' => $user->is_active ? 'Aktif' : 'Nonaktif'];
    }

    /** Kejadian sensitif dicatat terpisah (ubah peran, aktif/nonaktif, atur ulang kata sandi) agar mudah diaudit. */
    private function logAccountChanges(User $user, ?array $before, array $after, bool $passwordSet): void
    {
        $unit = $user->work_unit_id;
        if ($before === null) {
            ActivityLog::record('employee', 'created', 'Menambah pegawai '.$user->name.' sebagai '.$after['role'], $user, $unit, null,
                collect($after)->filter(fn ($value) => $value !== null)->map(fn ($value) => ['to' => $value])->all());

            return;
        }
        $diff = collect($after)->filter(fn ($value, $key) => $before[$key] !== $value)->map(fn ($value, $key) => ['from' => $before[$key], 'to' => $value]);
        $logged = false;
        if ($diff->has('role')) {
            ActivityLog::record('employee', 'role_changed', 'Mengubah peran '.$user->name.': '.$before['role'].' → '.$after['role'], $user, $unit, null, $diff->only('role')->all());
            $logged = true;
        }
        if ($diff->has('is_active')) {
            ActivityLog::record('employee', $user->is_active ? 'activated' : 'deactivated', ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan').' akun '.$user->name, $user, $unit, null, $diff->only('is_active')->all());
            $logged = true;
        }
        if ($passwordSet) {
            ActivityLog::record('employee', 'password_reset', 'Mengatur ulang kata sandi '.$user->name, $user, $unit);
            $logged = true;
        }
        $rest = $diff->except(['role', 'is_active']);
        if ($rest->isNotEmpty() || ! $logged) {
            ActivityLog::record('employee', 'updated', 'Memperbarui data pegawai '.$user->name, $user, $unit, null, $rest->all() ?: null);
        }
    }
}
