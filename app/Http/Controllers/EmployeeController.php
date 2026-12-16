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
            'roles' => Role::when($locked, fn ($q) => $q->where('code', '!=', 'super_admin'))->orderBy('level')->get(),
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
            // Admin OPD tidak dapat memindahkan pegawai ke OPD lain atau memberi peran Super Admin.
            abort_if(Role::whereKey($data['role_id'])->value('code') === 'super_admin', 403);
            abort_if(($data['work_unit_id'] ?? null) && (int) $data['work_unit_id'] !== $locked, 403);
            $data['work_unit_id'] = $locked;
        }
        $isNew = ! $user->exists;
        app(IdentityPhoto::class)->save($user, $request->file('photo'), $request->boolean('remove_photo'), 'photo_path', 'profile-photos', function () use ($user, $data, $writer) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            $writer->save($user,$data);
        });

        ActivityLog::record('employee', $isNew ? 'created' : 'updated', ($isNew ? 'Menambah pegawai ' : 'Memperbarui data pegawai ').$user->name, $user, $user->work_unit_id);

        return to_route('admin.employees.index')->with('success','Data pegawai berhasil disimpan.');
    }
}
