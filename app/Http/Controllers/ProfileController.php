<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->canViewProfile($user), 403);

        $period = AssessmentPeriod::current($request->user()->work_unit_id);
        $backLabel = $request->user()->isMonitor() ? 'Laporan Penilaian' : 'Penilaian Perilaku';
        $backUrl = $request->user()->isMonitor() ? route('admin.summary') : route('assessment.index');
        if ($request->user()->isSuperAdmin() && $request->query('from') === 'employees') {
            $filters = $request->query('filters', []);
            $filters = is_array($filters) ? array_filter(\Illuminate\Support\Arr::only($filters, ['q','unit','department','level','status','page','per_page']), 'is_scalar') : [];
            $backUrl = route('admin.employees.index', $filters);
            $backLabel = 'Data Pegawai';
        }

        return view('profile.show', [
            'user' => $user->load(['role', 'department']),
            'backUrl' => $backUrl, 'backLabel' => $backLabel,
            'canAssess' => $request->user()->canEvaluate($user)
                && $period && $period->tasks()->where('evaluator_id', $request->user()->id)->where('evaluatee_id', $user->id)->exists()
                && ! Assessment::where('assessment_period_id', $period->id)->where('evaluator_id', $request->user()->id)->where('evaluatee_id', $user->id)->exists(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nickname' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'min:8', 'max:25', 'regex:/^\+?[0-9() .-]+$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_photo' => ['sometimes', 'boolean'],
        ]);
        $user = $request->user();
        $oldPath = $user->photo_path;
        $newPath = null;
        if ($request->hasFile('photo')) {
            $newPath = $request->file('photo')->store('profile-photos', 'local');
            abort_unless($newPath, 500, 'Foto gagal disimpan. Silakan coba kembali.');
        }
        $user->nickname = $data['nickname'] ?? null;
        $user->phone = $data['phone'] ?? null;
        if ($newPath || $request->boolean('remove_photo')) {
            $user->photo_path = $newPath ?: null;
        }
        try {
            $user->save();
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        if ($oldPath && $oldPath !== $user->photo_path) {
            Storage::disk('local')->delete($oldPath);
        }

        return to_route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updateAccount(Request $request)
    {
        $user = $request->user();
        $data = $request->validateWithBag('account', [
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => $user->canChangeOwnPassword()
                ? ['nullable', 'string', 'min:8', 'max:128', 'confirmed']
                : ['prohibited'],
        ], ['password.prohibited' => "Kata sandi tidak dapat diganti dari halaman ini. Hubungi {$user->passwordContact()} untuk mengganti kata sandi."]);
        if ($user->email !== $data['email']) {
            $user->email = $data['email'];
            $user->email_verified_at = null;
        }
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->remember_token = Str::random(60);
        }
        $user->save();
        $request->session()->regenerate();

        ActivityLog::record('auth', 'account_updated', $user->canChangeOwnPassword() ? 'Memperbarui email/kata sandi akun sendiri' : 'Memperbarui email akun sendiri', $user);

        return to_route('profile.edit')->with('success', 'Akun berhasil diperbarui. Gunakan email dan password terbaru saat masuk kembali.');
    }

    public function photo(Request $request, User $user)
    {
        abort_unless($request->user()->canViewProfile($user), 403);
        abort_unless($user->photo_path && Storage::disk('local')->exists($user->photo_path), 404);

        return Storage::disk('local')->response($user->photo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
