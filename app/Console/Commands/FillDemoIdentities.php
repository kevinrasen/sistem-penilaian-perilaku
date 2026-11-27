<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class FillDemoIdentities extends Command
{
    protected $signature = 'demo:fill-identities {--dry-run : Tampilkan jumlah tanpa mengubah data}';

    protected $description = 'Isi NIP dan kode instansi dummy hanya pada kolom yang kosong';

    public function handle(): int
    {
        $plan = DB::transaction(function () {
            $units = WorkUnit::orderBy('id')->lockForUpdate()->get();
            $users = User::whereHas('role', fn ($q) => $q->whereIn('level', [1, 2, 3]))->orderBy('id')->lockForUpdate()->get();
            $plan = ['users' => [], 'work_units' => []];
            $usedNips = array_fill_keys(User::whereNotNull('nip')->pluck('nip')->all(), true);
            foreach ($users as $user) {
                if ($user->nip !== null && $user->nip !== '') {
                    continue;
                }
                $number = $user->id;
                do {
                    $nip = '00000000'.str_pad((string) $number++, 10, '0', STR_PAD_LEFT);
                } while (isset($usedNips[$nip]));
                if (strlen($nip) !== 18) {
                    throw new RuntimeException('ID terlalu besar untuk NIP dummy 18 digit.');
                }
                $usedNips[$nip] = true;
                $plan['users'][] = ['id' => $user->id, 'old' => $user->nip, 'new' => $nip];
            }
            $usedCodes = array_fill_keys($units->pluck('institution_code')->filter()->all(), true);
            foreach ($units as $unit) {
                if ($unit->institution_code !== null && $unit->institution_code !== '') {
                    continue;
                }
                $number = $unit->id;
                do {
                    $code = 'DEMO-OPD-'.str_pad((string) $number++, 4, '0', STR_PAD_LEFT);
                } while (isset($usedCodes[$code]));
                $usedCodes[$code] = true;
                $plan['work_units'][] = ['id' => $unit->id, 'old' => $unit->institution_code, 'new' => $code];
            }
            if (! $this->option('dry-run') && ($plan['users'] || $plan['work_units'])) {
                $backup = 'demo-identities/'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
                if (! Storage::disk('local')->put($backup, json_encode($plan, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('Cadangan identitas gagal disimpan. Data tidak diubah.');
                }
                foreach ($plan['users'] as $row) {
                    DB::table('users')->where('id', $row['id'])->update(['nip' => $row['new'], 'updated_at' => now()]);
                }
                foreach ($plan['work_units'] as $row) {
                    DB::table('work_units')->where('id', $row['id'])->update(['institution_code' => $row['new'], 'updated_at' => now()]);
                }
                $this->line('Cadangan perubahan: storage/app/private/'.$backup);
            }

            return $plan;
        });
        $this->info(($this->option('dry-run') ? 'Pratinjau' : 'Selesai').': '.count($plan['users']).' NIP dummy; '.count($plan['work_units']).' kode instansi dummy.');

        return self::SUCCESS;
    }
}
