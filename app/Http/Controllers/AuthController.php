<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials + ['is_active' => true])) {
            $request->session()->regenerate();
            ActivityLog::record('auth', 'login', 'Masuk ke sistem');

            return redirect()->intended('dashboard');
        }

        // Email yang dicoba tidak disimpan; unit diambil dari akun bila ada.
        $account = User::where('email', $credentials['email'])->first();
        ActivityLog::record('auth', 'login_failed', 'Percobaan masuk gagal', $account, $account?->work_unit_id, null);

        return back()->withErrors([
            'email' => 'Email atau Password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        ActivityLog::record('auth', 'logout', 'Keluar dari sistem');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
