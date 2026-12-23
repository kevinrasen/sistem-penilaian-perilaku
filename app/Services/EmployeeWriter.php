<?php

namespace App\Services;

use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeWriter
{
    public function save(User $user, array $data): User
    {
        $role = Role::findOrFail($data['role_id']);
        $unit = ($data['work_unit_id'] ?? null) ? WorkUnit::findOrFail($data['work_unit_id']) : null;
        if ($role->code !== 'super_admin' && (! $unit || ! $unit->is_active)) {
            throw ValidationException::withMessages(['work_unit_id' => 'Pilih OPD aktif.']);
        }
        if (in_array($role->level, [2, 3], true) && empty($data['department_id'])) {
            throw ValidationException::withMessages(['department_id' => 'Kabid dan staff wajib memiliki subunit.']);
        }
        if (! empty($data['department_id'])) {
            $department = Department::findOrFail($data['department_id']);
            if (! $department->is_active || $department->work_unit_id !== $unit?->id) {
                throw ValidationException::withMessages(['department_id' => 'Subunit tidak sesuai OPD atau nonaktif.']);
            }
        }
        $unitId = $role->code === 'super_admin' ? null : $unit?->id;
        $departmentId = in_array($role->level, [2, 3], true) ? $data['department_id'] : null;
        if ($user->exists) {
            $user->refresh();
        }
        if ($user->requires_password_setup && $data['is_active'] && empty($data['password'])) {
            throw ValidationException::withMessages(['password' => 'Tetapkan password awal sebelum mengaktifkan akun hasil impor.']);
        }
        if ($user->id === auth()->id() && (! $data['is_active'] || $role->id != auth()->user()->role_id)) {
            throw ValidationException::withMessages(['is_active' => 'Admin tidak dapat menonaktifkan atau mengubah perannya sendiri.']);
        }
        // Sistem tidak boleh kehilangan pengelola terakhirnya: akun admin hanya bisa dipulihkan oleh Super Admin.
        if ($user->exists && $user->is_active && $user->role?->code === 'super_admin' && ($role->code !== 'super_admin' || ! $data['is_active'])
            && ! User::whereKeyNot($user->id)->where('is_active', true)->whereHas('role', fn ($q) => $q->where('code', 'super_admin'))->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['is_active' => 'Harus ada minimal satu Super Admin aktif.']);
        }
        if ($user->exists && ($user->role_id != $role->id || $user->department_id != $departmentId || $user->work_unit_id != $unitId) && AssessmentPeriod::where('status', 'open')->whereHas('participants', fn ($q) => $q->where('users.id', $user->id))->exists()) {
            throw ValidationException::withMessages(['role_id' => 'Tutup periode terkait sebelum mengubah struktur pegawai.']);
        }
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'nip' => $data['nip'] ?? null, 'role_id' => $role->id, 'work_unit_id' => $unitId, 'department_id' => $departmentId]);
        $user->is_active = (bool) $data['is_active'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->requires_password_setup = false;
            $user->remember_token = Str::random(60);
            if ($user->exists && config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
            }
        }
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return $user;
    }
}
