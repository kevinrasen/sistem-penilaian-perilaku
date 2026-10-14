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

        foreach ($departments as $index => $department) {
            DB::table('departments')->insert(array_merge($department, [
                'code' => 'BIDANG-'.($index + 1),
                'work_unit_id' => DB::table('work_units')->where('code', 'DISKOMINFOSTANDI')->value('id'),
            ]));
        }
    }
}
