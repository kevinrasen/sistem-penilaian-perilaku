<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateBkpsdm extends Command
{
    protected $signature = 'app:create-bkpsdm {email=bkpsdm@bekasi.go.id}';

    protected $description = 'Membuat akun BKPSDM pertama dengan password acak tanpa mengubah akun yang sudah ada.';

    public function handle(): int
    {
        $email = $this->argument('email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Email tidak valid atau sudah digunakan.');

            return 1;
        }
        $password = Str::random(20);
        $role = Role::where('code', 'super_admin')->firstOrFail();
        User::create(['name' => 'BKPSDM', 'email' => $email, 'password' => $password, 'role_id' => $role->id, 'work_unit_id' => null, 'department_id' => null]);
        $this->line('Email: '.$email);
        $this->line('Password awal: '.$password);

        return 0;
    }
}
