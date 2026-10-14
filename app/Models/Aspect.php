<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aspect extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'instrument_version_id', 'position'];

    public function assessmentDetails()
    {
        return $this->hasMany(AssessmentDetail::class);
    }
}
