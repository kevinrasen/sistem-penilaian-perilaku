<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstrumentVersion extends Model
{
    protected $guarded = ['id', 'conversion_multiplier'];

    protected function casts(): array
    {
        return ['score_labels' => 'array', 'low_boundary' => 'float', 'high_boundary' => 'float', 'conversion_multiplier' => 'float'];
    }

    public function instrument()
    {
        return $this->belongsTo(Instrument::class);
    }

    public function questions()
    {
        return $this->hasMany(Aspect::class)->orderBy('position')->orderBy('id');
    }

    public function periods()
    {
        return $this->hasMany(AssessmentPeriod::class);
    }
}
