<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            $user = Auth::user();
            return redirect("/portal/{$user->role}/dashboard");
        }
        return view('bss');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak tepat.'])->withInput();
        }

        if ($user->status_akun !== 'Aktif') {
            return back()->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi Admin.'])->withInput();
        }

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak tepat.'])->withInput();
        }

        $request->session()->regenerate();

        AuditLog::catat($user, 'Login', 'users', $user->id);

        return redirect()->intended("/portal/{$user->role}/dashboard");
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLog::catat(Auth::user(), 'Logout', 'users', Auth::id());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk');
    }
}
