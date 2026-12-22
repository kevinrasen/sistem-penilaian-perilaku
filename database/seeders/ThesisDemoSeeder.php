<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\InstrumentVersion;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\PeriodWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo untuk lingkup skripsi: satu instansi (DISKOMINFOSTANDI), tanpa akun Super Admin/BKPSDM.
 * Seluruh nama, email, dan NIP adalah sintetis. Jalankan pada database kosong:
 *   php artisan migrate:fresh --seeder=ThesisDemoSeeder
 * Semua akun memakai password: password
 */
class ThesisDemoSeeder extends Seeder
{
    private const NAMES = [
        'kadis' => 'Hendra Wijayakusuma',
        'kabid' => ['Ratna Sari Dewi', 'Bambang Hartono', 'Yulia Permatasari', 'Agus Setiawan'],
        'staff' => [
            ['Dimas Pratama', 'Nadia Putri Lestari', 'Rizky Maulana', 'Siti Aminah', 'Fajar Nugroho'],
            ['Intan Wulandari', 'Teguh Santoso', 'Maya Anggraini', 'Ilham Ramadhan', 'Dewi Kartika'],
            ['Arif Budiman', 'Lestari Handayani', 'Yoga Saputra', 'Putri Rahmawati', 'Hadi Kurniawan'],
            ['Wulan Sari', 'Eko Prasetyo', 'Rina Marlina', 'Andi Firmansyah', 'Sri Mulyani'],
        ],
    ];

    public function run(): void
    {
        // Pengaman untuk server (misalnya Railway): jangan menimpa database yang sudah berisi akun.
        if (User::exists()) {
            $this->command?->warn('ThesisDemoSeeder dilewati: database sudah berisi akun. Gunakan migrate:fresh untuk mengulang data demo.');

            return;
        }
        $this->call([RoleSeeder::class, DepartmentSeeder::class, AspectSeeder::class]);
        mt_srand(2026);

        $unit = WorkUnit::where('code', 'DISKOMINFOSTANDI')->firstOrFail();
        $unit->update(['institution_code' => 'DEMO-OPD-0001']);
        $version = InstrumentVersion::with('questions')->where('status', 'published')->firstOrFail();
        $role = fn (string $code) => Role::where('code', $code)->value('id');
        $nip = 0;
        $account = function (string $name, string $email, string $roleCode, ?int $department) use ($unit, $role, &$nip) {
            return User::create(['name' => $name, 'email' => $email, 'password' => Hash::make('password'), 'role_id' => $role($roleCode),
                'work_unit_id' => $unit->id, 'department_id' => $department, 'nip' => $roleCode === 'opd_admin' ? null : '00000000'.str_pad((string) ++$nip, 10, '0', STR_PAD_LEFT)]);
        };

        $admin = $account('Admin SIKAP Diskominfostandi', 'admin@sikap.test', 'opd_admin', null);
        $employees = collect([$account(self::NAMES['kadis'], 'kadis@sikap.test', 'kadis', null)]);
        foreach (Department::where('work_unit_id', $unit->id)->orderBy('id')->get()->values() as $i => $department) {
            $employees->push($account(self::NAMES['kabid'][$i], 'kabid'.($i + 1).'@sikap.test', 'kabid', $department->id));
            foreach (self::NAMES['staff'][$i] as $j => $name) {
                $employees->push($account($name, 'staff'.($i + 1).'.'.($j + 1).'@sikap.test', 'staff', $department->id));
            }
        }
        // Profil perilaku sintetis per pegawai agar grafik menampilkan variasi yang wajar.
        $profiles = $employees->mapWithKeys(fn ($u) => [$u->id => mt_rand(55, 90) / 10]);

        $workflow = app(PeriodWorkflow::class);
        $today = now('Asia/Jakarta')->startOfDay();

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

        // Periode berjalan: sebagian tugas sudah dikirim agar monitoring dan riwayat menunjukkan progres.
        $current = AssessmentPeriod::create(['name' => 'Penilaian Perilaku Semester Berjalan', 'work_unit_id' => $unit->id, 'instrument_version_id' => $version->id,
            'starts_on' => $today->copy()->subMonths(4)->startOfMonth(), 'ends_on' => $today->copy()->addDays(21)]);
        $current->participants()->sync($employees->pluck('id'));
        $workflow->transition($current, 'open');
        $this->fill($current, $version, $profiles, 0.65, Carbon::parse($current->starts_on), $today, 0.0);

        // Contoh catatan log aktivitas pengelolaan.
        ActivityLog::record('period', 'status', 'Mengubah status periode '.$past->name.' menjadi Ditutup', $past, $unit->id, $admin);
        ActivityLog::record('period', 'status', 'Mengubah status periode '.$current->name.' menjadi Dibuka', $current, $unit->id, $admin);
        ActivityLog::record('report', 'exported', 'Mengekspor rekap (XLSX) periode '.$past->name, $past, $unit->id, $admin);
    }

    /** Mengisi sebagian tugas dengan skor sintetis di sekitar profil pegawai yang dinilai. */
    protected function fill(AssessmentPeriod $period, InstrumentVersion $version, $profiles, float $completion, Carbon $from, Carbon $to, float $improvement): void
    {
        $span = max(1, $from->diffInDays($to));
        foreach ($period->tasks()->orderBy('id')->get() as $task) {
            if (mt_rand(1, 100) > $completion * 100) {
                continue;
            }
            $base = $profiles[$task->evaluatee_id] - $improvement;
            $sentAt = $from->copy()->addDays(mt_rand(0, (int) $span))->setTime(mt_rand(8, 16), mt_rand(0, 59));
            $scores = $version->questions->mapWithKeys(fn ($q) => [$q->id => (int) max($version->scale_min, min($version->scale_max, round($base + mt_rand(-15, 15) / 10)))]);
            $assessment = new Assessment(['assessment_period_id' => $period->id, 'evaluator_id' => $task->evaluator_id, 'evaluatee_id' => $task->evaluatee_id,
                'recommendation_status' => $scores->avg() >= $version->low_boundary ? mt_rand(1, 100) <= 85 : mt_rand(1, 100) <= 25,
                'evaluator_name' => $task->evaluator_name, 'evaluatee_name' => $task->evaluatee_name,
                'department_name' => $task->evaluatee_department, 'department_id_snapshot' => $task->evaluatee_department_id]);
            $assessment->created_at = $sentAt->utc();
            $assessment->updated_at = $sentAt->utc();
            $assessment->save();
            foreach ($scores as $aspectId => $score) {
                $assessment->details()->create(['aspect_id' => $aspectId, 'score' => $score]);
            }
        }
    }
}
