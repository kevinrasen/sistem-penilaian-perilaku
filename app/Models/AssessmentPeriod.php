<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentPeriod extends Model
{
    protected $fillable = ['name', 'starts_on', 'ends_on', 'status', 'is_legacy', 'work_unit_id', 'instrument_version_id'];

    public function version()
    {
        return $this->belongsTo(InstrumentVersion::class, 'instrument_version_id');
    }

    public function workUnit()
    {
        return $this->belongsTo(WorkUnit::class);
    }

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_legacy' => 'boolean'];
    }

    public function participants()
    {
        return $this->belongsToMany(User::class);
    }

    public function tasks()
    {
        return $this->hasMany(AssessmentTask::class);
    }

    public function assessments()
    {
        return $this->hasMany(Assessment::class);
    }

    public static function current(?int $unit = null): ?self
    {
        $today = now('Asia/Jakarta')->toDateString();

        return static::with(['version.questions', 'workUnit'])->when($unit, fn ($q) => $q->where('work_unit_id', $unit))->where('status', 'open')->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)->first();
    }

    public function acceptsSubmissions(): bool
    {
        $today = now('Asia/Jakarta')->toDateString();

        return $this->status === 'open' && $this->starts_on->toDateString() <= $today && $this->ends_on->toDateString() >= $today;
    }

    public function getStatusLabelAttribute(): string
    {
        return ['draft' => 'Draft', 'open' => 'Dibuka', 'closed' => 'Ditutup', 'archived' => 'Diarsipkan'][$this->status];
    }
}
