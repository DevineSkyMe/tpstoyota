<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts that just signed in with a known/default password may only reach the
 * password-change screen (and logout) until they pick a new one.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('must_change_password')) {
            return $next($request);
        }

        if ($request->routeIs('settings', 'settings.password', 'profile.password', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Ganti password default Anda terlebih dahulu di menu Pengaturan.');
        }

        return redirect()->route('settings')
            ->with('warning', 'Password Anda masih password default/lemah. Ganti password terlebih dahulu sebelum menggunakan portal.');
    }
}
