<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PasswordPolicy;
use App\Services\PasswordResetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class PasswordResetController extends Controller
{
    private const GENERIC = 'Jika akun aktif dan email terdaftar, link reset akan dikirim. Periksa kotak masuk dan spam.';

    private function page(string $view, array $data = [])
    {
        return response()->view($view, $data)->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('X-Frame-Options', 'DENY')->header('X-Content-Type-Options', 'nosniff');
    }

    public function forgot()
    {
        return $this->page('auth.forgot-password');
    }

    public function send(Request $request, PasswordResetService $service)
    {
        $data = $request->validate(['email' => 'required|string|email|max:255']);
        $service->send($data['email']);
        return redirect()->route('password.request')->with('status', self::GENERIC);
    }

    public function form(Request $request, string $token)
    {
        $email = $request->query('email');
        return $this->page('auth.reset-password', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function reset(Request $request, string $token, PasswordResetService $service)
    {
        $validator = Validator::make($request->only('email', 'password', 'password_confirmation'), ['email' => 'required|string|email|max:255', 'password' => ['required', 'confirmed', ...PasswordPolicy::rules()]]);
        $email = $request->input('email');
        $retry = fn() => redirect()->route('password.reset', ['token' => $token, 'email' => is_string($email) ? $email : '']);
        if ($validator->fails()) {
            return $retry()->withErrors($validator)->withInput($request->only('email'));
        }
        $data = $validator->validated();
        if (!$service->reset($data['email'], $token, $data['password'])) {
            return $retry()->withErrors(['email' => 'Link reset tidak valid atau kedaluwarsa. Ajukan link baru.'])->withInput($request->only('email'));
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }

    public function adminSend(Request $request, User $person, PasswordResetService $service)
    {
        abort_unless($request->user()->admin(), 403);
        abort_unless($person->active, 422, 'Link reset hanya dapat dikirim ke akun aktif.');
        return match ($service->send($person->email, $request->user()->id, $person->id)) {
            'sent' => back()->with('success', 'Link reset kata sandi dikirim ke email pengguna terdaftar.'),
            'throttled' => back()->withErrors(['reset' => 'Tunggu minimal 60 detik sebelum mengirim link lagi.']),
            default => back()->withErrors(['reset' => 'Link belum dapat dikirim. Periksa konfigurasi APP_URL, sesi dan layanan email.']),
        };
    }
}
