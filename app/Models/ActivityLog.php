<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan aktivitas penting untuk pengendalian sistem.
 * Log hanya ditambah, tidak pernah diubah atau dihapus melalui aplikasi,
 * dan tidak boleh memuat skor, target penilaian, atau identitas penilai.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const CATEGORIES = [
        'auth' => 'Autentikasi',
        'employee' => 'Pegawai',
        'structure' => 'Unit & Bidang',
        'instrument' => 'Instrumen',
        'period' => 'Periode',
        'assessment' => 'Penilaian',
        'report' => 'Laporan',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'diff' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function workUnit()
    {
        return $this->belongsTo(WorkUnit::class);
    }

    /** Label kolom perubahan untuk ditampilkan di Log Aktivitas. */
    public const CHANGE_LABELS = ['name' => 'Nama', 'email' => 'Email', 'nip' => 'NIP', 'role' => 'Peran', 'work_unit' => 'OPD', 'department' => 'Bidang', 'is_active' => 'Status'];

    /** @param  array<string, array{from: mixed, to: mixed}>|null  $changes  Rincian sebelum -> sesudah; jangan memuat kata sandi. */
    public static function record(string $category, string $action, string $description, ?Model $subject = null, ?int $workUnitId = null, ?User $actor = null, ?array $changes = null): self
    {
        $actor ??= auth()->user();

        return static::create([
            'user_id' => $actor?->id,
            'user_name' => $actor?->name,
            'work_unit_id' => $workUnitId ?? $actor?->work_unit_id,
            'category' => $category,
            'action' => $action,
            'description' => mb_substr($description, 0, 255),
            'diff' => $changes ?: null,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()?->ip(),
        ]);
    }

    /** Ringkasan perubahan satu baris, misalnya "Peran: Staff → Kabid · Status: Aktif → Nonaktif". */
    public function changeSummary(): ?string
    {
        if (! $this->diff) {
            return null;
        }

        return collect($this->diff)->map(fn ($change, $field) => (self::CHANGE_LABELS[$field] ?? $field).': '
            .(isset($change['from']) ? ($change['from'] ?? '-').' → ' : '').($change['to'] ?? '-'))->implode(' · ');
    }

    public function save(array $options = [])
    {
        // Log bersifat append-only.
        if ($this->exists) {
            throw new \LogicException('Log aktivitas tidak dapat diubah.');
        }

        return parent::save($options);
    }

    public function delete()
    {
        throw new \LogicException('Log aktivitas tidak dapat dihapus.');
    }
}
