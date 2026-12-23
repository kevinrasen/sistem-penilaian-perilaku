<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'department_id',
        'work_unit_id',
        'nip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'requires_password_setup' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function workUnit()
    {
        return $this->belongsTo(WorkUnit::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->code === 'super_admin';
    }

    public function isMonitor(): bool
    {
        return $this->isSuperAdmin() || $this->role?->code === 'opd_admin';
    }

    /** Pimpinan (Kadis): tetap menilai seperti pegawai, ditambah akses baca laporan unitnya. */
    public function isLeader(): bool
    {
        return $this->role?->code === 'kadis';
    }

    /** Hanya Super Admin yang mengganti kata sandi sendiri; kata sandi akun lain diatur lewat data pegawai. */
    public function canChangeOwnPassword(): bool
    {
        return $this->isSuperAdmin();
    }

    /** Pihak yang dihubungi bila kata sandi perlu diganti. */
    public function passwordContact(): string
    {
        return $this->isMonitor() ? 'Super Admin' : 'Admin';
    }

    /** Akun admin (Admin OPD dan Super Admin) hanya dikelola Super Admin; Admin OPD mengelola Kadis, Kabid, dan Staf di unitnya. */
    public function canManageAccount(User $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->isMonitor() && $this->work_unit_id !== null && $target->work_unit_id === $this->work_unit_id
            && in_array($target->role?->level, [1, 2, 3], true);
    }

    public function canViewReports(): bool
    {
        return $this->isMonitor() || ($this->isLeader() && $this->work_unit_id !== null);
    }

    /** Instrumen lintas OPD hanya dikelola Super Admin; Admin OPD mengelola instrumen unitnya sendiri. */
    public function canManageInstrument(Instrument $instrument): bool
    {
        return $this->isSuperAdmin() || ($this->isMonitor() && $this->work_unit_id && $instrument->work_unit_id === $this->work_unit_id);
    }

    public function canViewProfile(User $target): bool
    {
        return $this->is($target) || $this->isSuperAdmin() || ($this->canViewReports() && $this->work_unit_id && $this->work_unit_id === $target->work_unit_id) || $this->canEvaluate($target);
    }

    public function canEvaluate(User $target): bool
    {
        $level = $this->role?->level;
        $targetLevel = $target->role?->level;

        if (! $this->is_active || ! $target->is_active || ! $this->work_unit_id || $this->work_unit_id !== $target->work_unit_id
            || ! $this->workUnit?->is_active || ($this->department && ! $this->department->is_active) || ($target->department && ! $target->department->is_active) || $this->is($target)
            || ! in_array($level, [1, 2, 3], true)
            || ! in_array($targetLevel, [1, 2, 3], true)
            || abs($level - $targetLevel) > 1) {
            return false;
        }

        if ($level === 1 || $targetLevel === 1) {
            return true;
        }

        return $this->department_id !== null
            && $target->department_id !== null
            && $this->department_id === $target->department_id;
    }
}
