<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\InstrumentVersion;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\PeriodWorkflow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo lingkup luas untuk presentasi ke pengguna: data skripsi (DISKOMINFOSTANDI) ditambah
 * akun Super Admin BKPSDM dan dua OPD lain. Data DISKOMINFOSTANDI tidak diubah, jadi tampilan
 * Admin OPD dan screenshot skripsi tetap sama. Seluruh nama, email, dan NIP adalah sintetis.
 *
 * Database kosong:            php artisan migrate:fresh --seeder=MultiOpdDemoSeeder
 * Database demo skripsi lama: php artisan db:seed --class=MultiOpdDemoSeeder (hanya menambah)
 * Semua akun memakai password: password
 */
class MultiOpdDemoSeeder extends ThesisDemoSeeder
{
    private const UNITS = [
        [
            'code' => 'BKPSDM', 'name' => 'BKPSDM Kota Bekasi', 'institution_code' => 'DEMO-OPD-0002', 'slug' => 'bkpsdm', 'completion' => 0.8,
            'departments' => ['Bidang Mutasi dan Promosi', 'Bidang Pengembangan Kompetensi', 'Bidang Penilaian Kinerja dan Penghargaan'],
            'kadis' => 'Rahmat Hidayat',
            'kabid' => ['Sri Wahyuni', 'Joko Susilo', 'Nurul Hidayah'],
            'staff' => [
                ['Bayu Aditya', 'Fitri Handayani', 'Gilang Ramadhan'],
                ['Lia Amalia', 'Rudi Hermawan', 'Sinta Maharani'],
                ['Taufik Hidayat', 'Ayu Lestari', 'Wahyu Pratama'],
            ],
        ],
        [
            'code' => 'DISDUKCAPIL', 'name' => 'DISDUKCAPIL Kota Bekasi', 'institution_code' => 'DEMO-OPD-0003', 'slug' => 'dukcapil', 'completion' => 0.35,
            'departments' => ['Bidang Pelayanan Pendaftaran Penduduk', 'Bidang Pelayanan Pencatatan Sipil', 'Bidang Pengelolaan Informasi Administrasi Kependudukan'],
            'kadis' => 'Suryani Puspitasari',
            'kabid' => ['Dedi Kurniawan', 'Mega Safitri', 'Hendro Saputro'],
            'staff' => [
                ['Anisa Rahma', 'Bagas Wicaksono', 'Citra Dewanti'],
                ['Doni Setiadi', 'Eka Novitasari', 'Farhan Akbar'],
                ['Gita Paramitha', 'Irfan Hakim', 'Juwita Sari'],
            ],
        ],
    ];

    public function run(): void
    {
        $superRole = Role::where('code', 'super_admin');
        if (User::exists() && User::whereIn('role_id', $superRole->pluck('id'))->exists()) {
            $this->command?->warn('MultiOpdDemoSeeder dilewati: akun Super Admin sudah ada.');

            return;
        }
        // Pengaman: hanya menambah ke database demo skripsi, tidak ke database berisi data lain.
        if (User::exists() && ! User::where('email', 'admin@sikap.test')->exists()) {
            $this->command?->warn('MultiOpdDemoSeeder dilewati: database berisi akun selain data demo.');

            return;
        }
        if (! User::exists()) {
            $this->call(ThesisDemoSeeder::class);
        }
        mt_srand(2027);

        $role = fn (string $code) => Role::where('code', $code)->value('id');
        $super = User::create(['name' => 'Super Admin BKPSDM', 'email' => 'superadmin@sikap.test', 'password' => Hash::make('password'),
            'role_id' => $role('super_admin'), 'work_unit_id' => null, 'department_id' => null, 'nip' => null]);
        $version = InstrumentVersion::with('questions')->where('status', 'published')->whereHas('instrument', fn ($q) => $q->whereNull('work_unit_id'))->orderBy('id')->firstOrFail();
        $workflow = app(PeriodWorkflow::class);
        $today = now('Asia/Jakarta')->startOfDay();
        $nip = 100;

        foreach (self::UNITS as $config) {
            $unit = WorkUnit::create(['code' => $config['code'], 'name' => $config['name'], 'institution_code' => $config['institution_code'], 'is_active' => true]);
            ActivityLog::record('structure', 'unit_saved', 'Menambah perangkat daerah '.$unit->name, null, $unit->id, $super);
            $slug = $config['slug'];
            $account = function (string $name, string $email, string $roleCode, ?int $department) use ($unit, $role, &$nip) {
                return User::create(['name' => $name, 'email' => $email, 'password' => Hash::make('password'), 'role_id' => $role($roleCode),
                    'work_unit_id' => $unit->id, 'department_id' => $department, 'nip' => $roleCode === 'opd_admin' ? null : '00000000'.str_pad((string) ++$nip, 10, '0', STR_PAD_LEFT)]);
            };

            $admin = $account('Admin SIKAP '.$config['code'], "admin.{$slug}@sikap.test", 'opd_admin', null);
            $employees = collect([$account($config['kadis'], "kadis.{$slug}@sikap.test", 'kadis', null)]);
            foreach ($config['departments'] as $i => $departmentName) {
                $department = Department::create(['name' => $departmentName, 'code' => 'BIDANG-'.($i + 1), 'work_unit_id' => $unit->id, 'is_active' => true]);
                $employees->push($account($config['kabid'][$i], 'kabid'.($i + 1).".{$slug}@sikap.test", 'kabid', $department->id));
                foreach ($config['staff'][$i] as $j => $name) {
                    $employees->push($account($name, 'staff'.($i + 1).'.'.($j + 1).".{$slug}@sikap.test", 'staff', $department->id));
                }
            }
            $profiles = $employees->mapWithKeys(fn ($u) => [$u->id => mt_rand(55, 90) / 10]);

            // Periode lalu: dibuka, diisi lengkap, lalu ditutup dan jadwalnya dipindah ke masa lalu.
            $past = AssessmentPeriod::create(['name' => 'Penilaian Perilaku Semester Lalu', 'work_unit_id' => $unit->id, 'instrument_version_id' => $version->id,
                'starts_on' => $today->copy()->subDays(1), 'ends_on' => $today->copy()->addDay()]);
            $past->participants()->sync($employees->pluck('id'));
            $workflow->transition($past, 'open');
            $pastStart = $today->copy()->subMonths(11)->startOfMonth();
            $pastEnd = $pastStart->copy()->addMonths(5)->endOfMonth()->startOfDay();
            $this->fill($past, $version, $profiles, 1.0, $pastStart, $pastEnd, 0.3);
            $workflow->transition($past, 'closed');
            $past->update(['starts_on' => $pastStart, 'ends_on' => $pastEnd]);

            // Periode berjalan: tingkat penyelesaian berbeda per OPD agar pemantauan lintas OPD terlihat kontras.
            $current = AssessmentPeriod::create(['name' => 'Penilaian Perilaku Semester Berjalan', 'work_unit_id' => $unit->id, 'instrument_version_id' => $version->id,
                'starts_on' => $today->copy()->subMonths(4)->startOfMonth(), 'ends_on' => $today->copy()->addDays(21)]);
            $current->participants()->sync($employees->pluck('id'));
            $workflow->transition($current, 'open');
            $this->fill($current, $version, $profiles, $config['completion'], Carbon::parse($current->starts_on), $today, 0.0);

            ActivityLog::record('period', 'status', 'Mengubah status periode '.$past->name.' menjadi Ditutup', $past, $unit->id, $admin);
            ActivityLog::record('period', 'status', 'Mengubah status periode '.$current->name.' menjadi Dibuka', $current, $unit->id, $admin);
        }
    }
}
