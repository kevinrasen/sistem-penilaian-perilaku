<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin DISKOMINFOSTANDI',
            'email' => 'admin@bekasi.go.id',
            'password' => Hash::make('password'),
            'role_id' => DB::table('roles')->where('code', 'opd_admin')->value('id'),
            'work_unit_id' => DB::table('work_units')->where('code', 'DISKOMINFOSTANDI')->value('id'),
            'department_id' => null,
        ]);

        // Kadis
        User::create([
            'name' => 'Kepala Dinas DISKOMINFOSTANDI',
            'email' => 'kadis@bekasi.go.id',
            'password' => Hash::make('password'),
            'role_id' => DB::table('roles')->where('code', 'kadis')->value('id'),
            'work_unit_id' => DB::table('work_units')->where('code', 'DISKOMINFOSTANDI')->value('id'),
            'department_id' => null,
        ]);

        // 4 Kabid (masing-masing 1 per bidang)
        foreach (DB::table('departments')->orderBy('id')->get() as $department) {
            $i = $department->id;
            $departmentName = preg_replace('/^Bidang\s+/u', '', $department->name);
            User::create([
                'name' => 'Kabid '.$departmentName,
                'email' => "kabid{$i}@bekasi.go.id",
                'password' => Hash::make('password'),
                'role_id' => DB::table('roles')->where('code', 'kabid')->value('id'),
                'work_unit_id' => $department->work_unit_id,
                'department_id' => $i,
            ]);

            // 5 Pegawai di bawah tiap Kabid
            for ($j = 1; $j <= 5; $j++) {
                User::create([
                    'name' => "Staff {$j} {$departmentName}",
                    'email' => "pegawai{$i}_{$j}@bekasi.go.id",
                    'password' => Hash::make('password'),
                    'role_id' => DB::table('roles')->where('code', 'staff')->value('id'),
                    'work_unit_id' => $department->work_unit_id,
                    'department_id' => $i,
                ]);
            }
        }
    }
}
