<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@bekasi.go.id',
            'password' => Hash::make('password'),
            'role_id' => 1, // Admin
            'department_id' => null,
        ]);

        // Kadis
        User::create([
            'name' => 'Kepala Dinas',
            'email' => 'kadis@bekasi.go.id',
            'password' => Hash::make('password'),
            'role_id' => 2, // Kadis
            'department_id' => null,
        ]);

        // 4 Kabid (masing-masing 1 per bidang)
        for ($i = 1; $i <= 4; $i++) {
            User::create([
                'name' => 'Kepala Bidang ' . $i,
                'email' => "kabid{$i}@bekasi.go.id",
                'password' => Hash::make('password'),
                'role_id' => 3, // Kabid
                'department_id' => $i,
            ]);

            // 5 Pegawai di bawah tiap Kabid
            for ($j = 1; $j <= 5; $j++) {
                User::create([
                    'name' => "Pegawai Bidang {$i} Anak {$j}",
                    'email' => "pegawai{$i}_{$j}@bekasi.go.id",
                    'password' => Hash::make('password'),
                    'role_id' => 4, // Pegawai
                    'department_id' => $i,
                ]);
            }
        }
    }
}
