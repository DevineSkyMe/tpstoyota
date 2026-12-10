<?php

namespace App\Http\Controllers;

use App\Support\WeakPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the portal login screen.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate a portal account using its username.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['username']).'|'.$request->ip();
        // A second, per-IP bucket stops one client from password-spraying many usernames.
        $ipKey = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipKey));

            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan login. Coba lagi dalam '.$seconds.' detik.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);
            RateLimiter::hit($ipKey);

            throw ValidationException::withMessages([
                'username' => 'Username atau password tidak sesuai.',
            ]);
        }

                RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        // A known/default password may still log in, but is forced to change it before using the portal.
        if (WeakPasswords::isWeak($credentials['password'])) {
            $request->session()->put('must_change_password', true);
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang, '.Auth::user()->display_name.'!');
    }

    /**
     * End the current portal session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari TPS Portal.');
    }
}
