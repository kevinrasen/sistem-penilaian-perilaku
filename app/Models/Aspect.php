<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aspect extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

    public function assessmentDetails()
    {
        return $this->hasMany(AssessmentDetail::class);
    }
}
