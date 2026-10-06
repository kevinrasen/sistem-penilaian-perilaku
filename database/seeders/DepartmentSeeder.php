<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'Bidang E-Government'],
            ['name' => 'Bidang Statistik'],
            ['name' => 'Bidang Komunikasi Publik'],
            ['name' => 'Bidang Persandian dan Keamanan Informasi'],
        ];

        DB::table('departments')->insert($departments);
    }
}
