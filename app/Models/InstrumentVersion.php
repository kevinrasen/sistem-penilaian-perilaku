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

    /** Draft selalu dapat diedit; instrumen terbit hanya selama belum dipakai periode penilaian. */
    public function isEditable(): bool
    {
        if ($this->status === 'draft') {
            return true;
        }

        return $this->status === 'published'
            && ! (isset($this->periods_count) ? $this->periods_count > 0 : $this->periods()->exists());
    }
}
