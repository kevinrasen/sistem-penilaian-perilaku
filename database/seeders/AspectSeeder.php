<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AspectSeeder extends Seeder
{
    public function run(): void
    {
        $aspects = [
            ['name' => 'Kedisiplinan', 'description' => 'Ketaatan terhadap aturan waktu dan tata tertib kerja.'],
            ['name' => 'Tanggung Jawab', 'description' => 'Mampu menyelesaikan tugas dengan baik dan tuntas.'],
            ['name' => 'Kerjasama', 'description' => 'Kemampuan bekerja dalam tim dan mendukung rekan kerja.'],
            ['name' => 'Komunikasi', 'description' => 'Kemudahan dalam berkoordinasi dan berkomunikasi efektif.'],
            ['name' => 'Inisiatif', 'description' => 'Kemampuan mengambil langkah proaktif tanpa menunggu perintah.'],
            ['name' => 'Kejujuran', 'description' => 'Integritas dan transparansi dalam melaksanakan tugas.'],
            ['name' => 'Etika', 'description' => 'Sopan santun dan saling menghargai antar sesama pegawai.'],
            ['name' => 'Kualitas Kerja', 'description' => 'Hasil pekerjaan yang rapi, teliti, dan sesuai standar.'],
            ['name' => 'Adaptasi', 'description' => 'Mudah menyesuaikan diri terhadap perubahan dan lingkungan baru.'],
            ['name' => 'Kepemimpinan', 'description' => 'Mampu memberikan teladan dan mengarahkan orang lain dengan baik.'],
        ];

        DB::table('aspects')->insert($aspects);
    }
}
