<?php

namespace App\Http\Controllers;

use App\Services\PasswordResetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function captchaDriver(): string
    {
        return strtolower(trim((string) config('asetra.captcha')));
    }

    public function form(Request $r)
    {
        $driver = $this->captchaDriver();
        $a = $b = $challenge = null;
        if ($driver === 'math') {
            $a = random_int(2, 19);
            $b = random_int(2, 19);
            $challenge = Str::random(40);
            $challenges = array_filter($r->session()->get('captcha_challenges', []),
                fn ($item) => $item['expires_at'] > now()->timestamp);
            $challenges[$challenge] = ['answer' => (string) ($a + $b), 'expires_at' => now()->addMinutes(15)->timestamp];
            $r->session()->put('captcha_challenges', array_slice($challenges, -10, null, true));
        }

        return response()->view('auth.login', compact('driver', 'a', 'b', 'challenge'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = strtolower($d['email']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }
        RateLimiter::hit($key, 60);
        $valid = false;
        $driver = $this->captchaDriver();
        if ($driver === 'turnstile') {
            try {
                $res = Http::timeout(10)
                    ->asForm()
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret' => config('asetra.turnstile_secret'),
                        'response' => $r->input('cf-turnstile-response'),
                        'remoteip' => $r->ip(),
                    ]);
                $valid =
                    $res->successful() &&
                    $res->json('success') === true &&
                    $res->json('hostname') === config('asetra.turnstile_hostname');
            } catch (\Throwable $e) {
                $valid = false;
            }
        } elseif ($driver === 'math') {
            $challenge = $r->input('captcha_challenge');
            $answer = $r->input('captcha');
            if (is_string($challenge) && preg_match('/^[a-zA-Z0-9]{40}$/D', $challenge)) {
                $item = $r->session()->pull('captcha_challenges.'.$challenge);
                $valid = is_array($item) && $item['expires_at'] > now()->timestamp
                    && is_string($answer) && hash_equals($item['answer'], trim($answer));
            }
        } else {
            throw ValidationException::withMessages([
                'captcha' => 'Konfigurasi verifikasi keamanan tidak valid. Hubungi pengelola aplikasi.',
            ]);
        }
        if (! $valid) {
            throw ValidationException::withMessages([
                'captcha' => 'Captcha gagal atau kedaluwarsa. Muat ulang halaman.',
            ]);
        }
        if (! Auth::attempt([...$d, 'active' => true])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $r->session()->forget('captcha_challenges');
        $r->session()->regenerate();
        $r->session()->put('asetra.auth_fingerprint', PasswordResetService::fingerprint($r->user()));
        RateLimiter::clear($key);

        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }
}
