<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\UserAccount;
use App\Support\WeakPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
     * Authenticate a portal account using its username, NIK (with or without leading zeros), or email.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($credentials['username']);
        $throttleKey = Str::lower($loginInput).'|'.$request->ip();
        // A second, per-IP bucket stops one client from password-spraying many usernames.
        $ipKey = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipKey));

            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan login. Coba lagi dalam '.$seconds.' detik.',
            ]);
        }

        $account = $this->resolveAccount($loginInput);

        if (! $account || ! Hash::check($credentials['password'], (string) $account->password)) {
            RateLimiter::hit($throttleKey);
            RateLimiter::hit($ipKey);

            throw ValidationException::withMessages([
                'username' => 'Username / NIK / Email atau password tidak sesuai.',
            ]);
        }

        if ($account->isKaryawan() && $account->employee && $account->employee->status !== 'active') {
            throw ValidationException::withMessages([
                'username' => 'Akun karyawan ini berstatus nonaktif/keluar dan tidak dapat masuk ke portal.',
            ]);
        }

        Auth::login($account, $request->boolean('remember'));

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
     * Resolve a UserAccount from email, username (exact or legacy tps_/user_ prefix),
     * or Employee NIK (including leading-zero variants like 9405913 <-> 09405913).
     */
    private function resolveAccount(string $loginInput): ?UserAccount
    {
        $normalized = Str::lower(trim($loginInput));
        if ($normalized === '') {
            return null;
        }

        if (filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return UserAccount::with('employee')
                ->whereRaw('LOWER(email) = ?', [$normalized])
                ->first();
        }

        // 1. Direct username match (admin, omdd, tps_<nik>, user_<nik>, or plain NIK username).
        $account = UserAccount::with('employee')
            ->whereRaw('LOWER(username) = ?', [$normalized])
            ->first();

        if ($account) {
            return $account;
        }

        // 2. Match legacy prefixed usernames (tps_<nik> / user_<nik>) and stripped-zero variants.
        $cleanSlug = preg_replace('/[^a-z0-9]/', '', $normalized) ?? '';
        if ($cleanSlug !== '') {
            $strippedZero = ltrim($cleanSlug, '0');
            $candidates = array_values(array_unique(array_filter([
                'tps_'.$cleanSlug,
                'user_'.$cleanSlug,
                $strippedZero !== '' ? 'tps_'.$strippedZero : null,
                $strippedZero !== '' ? 'user_'.$strippedZero : null,
                $strippedZero !== '' ? $strippedZero : null,
            ])));

            $account = UserAccount::with('employee')
                ->whereIn(DB::raw('LOWER(username)'), $candidates)
                ->first();

            if ($account) {
                return $account;
            }
        }

        // 3. Match directly against employees.username (NIK), including leading-zero differences.
        $employeeQuery = Employee::query()
            ->whereRaw('LOWER(username) = ?', [$normalized]);

        if ($cleanSlug !== '' && ctype_digit($cleanSlug)) {
            $strippedZero = ltrim($cleanSlug, '0');
            if ($strippedZero !== '') {
                $employeeQuery->orWhereRaw("TRIM(LEADING '0' FROM username) = ?", [$strippedZero]);
            }
        }

        $employeeIds = $employeeQuery->pluck('id');
        if ($employeeIds->isNotEmpty()) {
            return UserAccount::with('employee')
                ->whereIn('employee_id', $employeeIds)
                ->orderBy('id')
                ->first();
        }

        return null;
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
