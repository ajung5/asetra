<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActiveAccount
{
    public function handle(Request $r, Closure $next)
    {
        $fingerprint = $r->session()->get('asetra.auth_fingerprint');
        if (! $r->user()?->active || (is_string($fingerprint) && !hash_equals(\App\Services\PasswordResetService::fingerprint($r->user()), $fingerprint))) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect()->route('login');
        }

return $next($r);
    }
}
