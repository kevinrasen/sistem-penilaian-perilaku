<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Admin', 'level' => 0],
            ['name' => 'Kadis', 'level' => 1],
            ['name' => 'Kabid', 'level' => 2],
            ['name' => 'Pegawai', 'level' => 3],
        ];

        DB::table('roles')->insert($roles);
    }
}
