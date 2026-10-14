<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $users = DB::table('users')
                ->join('roles', 'users.role_id', '=', 'roles.id')
                ->leftJoin('departments', 'users.department_id', '=', 'departments.id')
                ->select('users.id', 'users.department_id', 'roles.level', 'departments.name as department_name')
                ->orderBy('users.id')->get();
            $staffNumbers = [];
            foreach ($users as $user) {
                $departmentName = $user->department_name === null ? null : preg_replace('/^Bidang\s+/u', '', $user->department_name);
                $name = match ((int) $user->level) {
                    0 => 'Admin DISKOMINFOSTANDI',
                    1 => 'Kepala Dinas DISKOMINFOSTANDI',
                    2 => $departmentName ? 'Kabid '.$departmentName : null,
                    3 => $departmentName ? 'Staff '.($staffNumbers[$user->department_id] = ($staffNumbers[$user->department_id] ?? 0) + 1).' '.$departmentName : null,
                    default => null,
                };
                if ($name !== null) {
                    DB::table('users')->where('id', $user->id)->update(['name' => $name]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep display names on rollback to preserve any subsequent user data edits.
    }
};
