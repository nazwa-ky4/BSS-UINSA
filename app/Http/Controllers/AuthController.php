<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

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
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        try {
            $user = $this->authService->loginForSession(
                $credentials['email'],
                $credentials['password']
            );

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended("/portal/{$user->role}/dashboard");
        } catch (DomainException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        } catch (Throwable $e) {
            Log::error('Gagal memproses login', ['email' => $credentials['email'], 'exception' => $e]);

            return back()->withInput()->with('error', 'Terjadi kesalahan saat memproses login.');
        }
    }

    public function logout(Request $request)
    {
        try {
            $this->authService->logoutSession(Auth::user());

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/masuk');
        } catch (Throwable $e) {
            Log::error('Gagal memproses logout', ['exception' => $e]);

            return redirect('/masuk');
        }
    }
}
