<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller {
    public function form(Request $r) {
        $a = random_int(2, 19);
        $b = random_int(2, 19);
        $r->session()->put('captcha_answer', (string) ($a + $b));

        return view('auth.login', compact('a', 'b'));
    }

    public function login(Request $r) {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = strtolower($d['email']) . '|' . $r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam ' . RateLimiter::availableIn($key) . ' detik.'
            ]);
        }
        RateLimiter::hit($key, 60);
        $valid = false;
        if (config('asetra.captcha') === 'turnstile') {
            try {
                $res = Http::timeout(10)
                    ->asForm()
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret' => config('asetra.turnstile_secret'),
                        'response' => $r->input('cf-turnstile-response'),
                        'remoteip' => $r->ip()
                    ]);
                $valid =
                    $res->successful() &&
                    $res->json('success') === true &&
                    $res->json('hostname') === config('asetra.turnstile_hostname');
            } catch (\Throwable $e) {
                $valid = false;
            }
        } elseif (config('asetra.captcha') === 'math') {
            $answer = $r->session()->pull('captcha_answer');
            $valid = $answer !== null && hash_equals($answer, trim((string) $r->input('captcha')));
        }
        if (!$valid) {
            throw ValidationException::withMessages([
                'captcha' => 'Captcha gagal atau kedaluwarsa. Muat ulang halaman.'
            ]);
        }
        if (!Auth::attempt([...$d, 'active' => true])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $r->session()->regenerate();
        $r->session()->put('asetra.auth_fingerprint', \App\Services\PasswordResetService::fingerprint($r->user()));
        RateLimiter::clear($key);

        return redirect()->intended('/');
    }

    public function logout(Request $r) {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }
}
