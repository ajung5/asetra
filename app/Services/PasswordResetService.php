<?php

namespace App\Services;

use App\Models\Audit;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class PasswordResetService
{
    public static function fingerprint(User $user): string
    {
        return hash('sha256', $user->id.'|'.$user->getAuthPassword().'|'.$user->getRememberToken());
    }

    // Invoke while holding the user's row lock. Never log a token or password.
    public static function revoke(User $user): void
    {
        Password::broker('users')->deleteToken($user);
    }

    public static function invalidateSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
        }
    }

    public static function baseUrl(): ?string
    {
        $base = rtrim((string) config('app.url'), '/');
        $parts = parse_url($base);
        if (!filter_var($base, FILTER_VALIDATE_URL) || !is_array($parts) || empty($parts['host'])
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || (app()->environment('production') && ($parts['scheme'] !== 'https' || config('session.driver') !== 'database'
                || !in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'sendmail', 'ses', 'postmark', 'resend', 'mailgun'], true)))) {
            return null;
        }
        return $base;
    }

    public function send(string $email, ?int $actorId = null, ?int $targetId = null): string
    {
        $base = self::baseUrl();
        if ($base === null) {
            return 'unavailable';
        }
        $issued = DB::transaction(function () use ($email, $targetId) {
            $user = User::query()->where('email', $email)->where('active', true)
                ->when($targetId !== null, fn($q) => $q->whereKey($targetId))->lockForUpdate()->first();
            if (!$user) {
                return null;
            }
            $broker = Password::broker('users');
            if ($broker->getRepository()->recentlyCreatedToken($user)) {
                return 'throttled';
            }
            return [$user, $broker->createToken($user)];
        });
        if (!is_array($issued)) {
            return $issued === 'throttled' ? 'throttled' : 'unavailable';
        }
        [$user, $token] = $issued;
        $url = $base.route('password.reset', ['token' => $token, 'email' => $user->email], false);
        try {
            Notification::route('mail', $user->email)->notify(new ResetPasswordLink($url, (int) config('auth.passwords.users.expire')));
        } catch (\Throwable $e) {
            DB::transaction(function () use ($user, $token) {
                $current = User::whereKey($user->id)->lockForUpdate()->first();
                if ($current && $current->email === $user->email && Password::broker('users')->tokenExists($current, $token)) {
                    self::revoke($current);
                }
            });
            Log::warning('Asetra password reset mail delivery failed. Check mail configuration.');
            return 'unavailable';
        }
        Audit::create(['actor_id' => $actorId, 'action' => 'user.password_reset_requested', 'data' => ['user' => $user->id, 'source' => $actorId === null ? 'self' : 'admin']]);
        return 'sent';
    }

    public function reset(string $email, string $token, string $password): bool
    {
        if (app()->environment('production') && config('session.driver') !== 'database') {
            return false;
        }
        $user = DB::transaction(function () use ($email, $token, $password) {
            $user = User::where('email', $email)->where('active', true)->lockForUpdate()->first();
            if (!$user || !Password::broker('users')->tokenExists($user, $token)) {
                return null;
            }
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            self::revoke($user);
            self::invalidateSessions($user);
            Audit::create(['actor_id' => $user->id, 'action' => 'user.password_reset_completed', 'data' => ['user' => $user->id]]);
            return $user;
        });
        if (!$user) {
            return false;
        }
        event(new PasswordReset($user));
        return true;
    }
}
