<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Instrument extends Model
{
    protected $fillable = ['code', 'name', 'description', 'work_unit_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function versions()
    {
        return $this->hasMany(InstrumentVersion::class);
    }

    public function workUnit()
    {
        return $this->belongsTo(WorkUnit::class);
    }
}
