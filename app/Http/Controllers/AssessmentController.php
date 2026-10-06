<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Aspect;
use App\Models\Assessment;
use App\Models\AssessmentDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AssessmentController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();
        $roleLevel = optional($user->role)->level ?? 3;

        // Admin view
        if ($roleLevel === 0) {
            $assessments = Assessment::with(['evaluator', 'evaluatee', 'details.aspect'])->latest()->get();
            return view('dashboard.admin', compact('assessments'));
        }

        // Determine who this user can evaluate
        $allUsers = User::with(['role', 'department'])->where('id', '!=', $user->id)->get();
        
        $evaluableUsers = $allUsers->filter(function($target) use ($user, $roleLevel) {
            $targetLevel = optional($target->role)->level ?? 3;
            
            // Cannot evaluate admin (level 0)
            if ($targetLevel === 0) return false;
            
            // Level difference must be <= 1 (sesama, 1 tingkat atas, 1 tingkat bawah)
            if (abs($targetLevel - $roleLevel) > 1) return false;

            // Department Logic
            // Kadis (level 1) has no department, can evaluate Kabids (level 2) across all departments
            if (is_null($user->department_id) || is_null($target->department_id)) {
                return true;
            }

            // Otherwise, must be in the same department
            return $user->department_id === $target->department_id;
        });

        // Also get past assessments made by this user
        $myAssessments = Assessment::where('evaluator_id', $user->id)->pluck('evaluatee_id')->toArray();

        return view('dashboard.user', compact('evaluableUsers', 'myAssessments'));
    }

    public function create(User $target)
    {
        $user = Auth::user();
        $roleLevel = optional($user->role)->level ?? 3;
        $targetLevel = optional($target->role)->level ?? 3;

        // Validation security
        if (abs($targetLevel - $roleLevel) > 1) abort(403, 'Tidak memiliki hak menilai pegawai ini.');
        
        // Ensure not already evaluated
        $exists = Assessment::where('evaluator_id', $user->id)->where('evaluatee_id', $target->id)->exists();
        if ($exists) return redirect()->route('dashboard')->with('error', 'Anda sudah menilai pegawai ini.');

        $aspects = Aspect::all();
        return view('assessment.form', compact('target', 'aspects'));
    }

    public function store(Request $request, User $target)
    {
        $user = Auth::user();

        $request->validate([
            'aspects' => 'required|array',
            'aspects.*' => 'required|integer|min:1|max:10',
            'recommendation' => 'required|boolean'
        ]);

        $assessment = Assessment::create([
            'evaluator_id' => $user->id,
            'evaluatee_id' => $target->id,
            'recommendation_status' => $request->recommendation,
        ]);

        foreach ($request->aspects as $aspect_id => $score) {
            AssessmentDetail::create([
                'assessment_id' => $assessment->id,
                'aspect_id' => $aspect_id,
                'score' => $score
            ]);
        }

        return redirect()->route('dashboard')->with('success', 'Penilaian berhasil disimpan!');
    }
}
