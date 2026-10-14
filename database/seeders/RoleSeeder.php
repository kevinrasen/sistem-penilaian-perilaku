<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => 'opd_admin', 'name' => 'Admin OPD', 'level' => 0],
            ['code' => 'kadis', 'name' => 'Kadis', 'level' => 1],
            ['code' => 'kabid', 'name' => 'Kabid', 'level' => 2],
            ['code' => 'staff', 'name' => 'Staff', 'level' => 3],
            ['code' => 'super_admin', 'name' => 'Super Admin BKPSDM', 'level' => -1],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(['code' => $role['code']], $role);
        }
    }
}
