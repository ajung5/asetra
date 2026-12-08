<?php

namespace Tests\Feature;

use App\Models\Audit;
use App\Models\Opd;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Services\PasswordPolicy;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $name, string $role = 'user', bool $active = true): User
    {
        $opd = Opd::first() ?? Opd::create(['name' => 'Unit Uji', 'address' => 'Alamat']);

        return User::create(['name' => $name, 'email' => strtolower($name).'@example.test', 'password' => 'LegacyPassword123', 'role' => $role, 'active' => $active, 'opd_id' => $opd->id]);
    }

    public function test_policy_and_legacy_login(): void
    {
        foreach (['Short1!', 'lowercase123!', 'UPPERCASE123!', 'NoNumberSymbol!', 'NoSymbol12345', str_repeat('a', 70).'A1!', 'GoodPassword1!'.str_repeat('é', 35)] as $bad) {
            $this->assertTrue(Validator::make(['password' => $bad], ['password' => ['required', ...PasswordPolicy::rules()]])->fails());
        }
        $this->assertFalse(Validator::make(['password' => 'GoodPassword1!'], ['password' => PasswordPolicy::rules()])->fails());
        $user = $this->person('Legacy');
        $form = $this->get('/login')->assertOk()->assertSee('Lupa kata sandi?');
        $this->post('/login', [
            'email' => $user->email, 'password' => 'LegacyPassword123',
            'captcha_challenge' => $form->viewData('challenge'),
            'captcha' => (string) ($form->viewData('a') + $form->viewData('b')),
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_request_mail_uses_configured_host_and_reset_is_single_use(): void
    {
        config(['app.url' => 'https://asetra.example.test']);
        Notification::fake();
        $user = $this->person('Target');
        $this->get(route('password.request'))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->from(route('password.request'))->post('https://untrusted.example.test/forgot-password', ['email' => $user->email])->assertRedirect();
        $generic = session('status');
        $this->assertNotEmpty($generic);
        $url = null;
        Notification::assertSentOnDemand(ResetPasswordLink::class, function ($notification, $channels, $notifiable) use ($user, &$url) {
            $url = $notification->url;

            return $notifiable->routes['mail'] === $user->email && str_starts_with($url, 'https://asetra.example.test/reset-password/') && $notification->minutes === 30;
        });
        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->assertNotSame($token, DB::table('password_reset_tokens')->where('email', $user->email)->value('token'));
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertTrue(Password::broker('users')->tokenExists($user, $token));
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])->assertSessionHas('status', $generic);
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', $generic);
        Notification::assertCount(1);
        $reset = route('password.update', ['token' => $token]);
        $this->post($reset, ['email' => $user->email, 'password' => 'NoSymbol12345', 'password_confirmation' => 'NoSymbol12345'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('LegacyPassword123', $user->fresh()->password));
        $this->post($reset, ['email' => 'wrong@example.test', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'])->assertSessionHasErrors('email');
        $this->post($reset, ['email' => $user->email, 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        $this->assertGuest();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->post($reset, ['email' => $user->email, 'password' => 'AnotherPassword1!', 'password_confirmation' => 'AnotherPassword1!'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('audits', ['action' => 'user.password_reset_completed', 'actor_id' => $user->id]);
        $this->assertStringNotContainsString($token, Audit::all()->toJson());
    }

    public function test_admin_only_and_inactive_or_expired_tokens_fail(): void
    {
        config(['app.url' => 'https://asetra.example.test']);
        Notification::fake();
        $user = $this->person('Target');
        $inactive = $this->person('Inactive', 'user', false);
        $admin = $this->person('Admin', 'admin');
        $this->actingAs($user)->post(route('admin.users.password-reset', $user))->assertForbidden();
        Notification::assertNothingSent();
        $this->actingAs($admin)->post(route('admin.users.password-reset', $inactive))->assertStatus(422);
        $this->post(route('admin.users.password-reset', $user))->assertSessionHas('success');
        $this->assertDatabaseHas('audits', ['action' => 'user.password_reset_requested', 'actor_id' => $admin->id]);
        Notification::assertCount(1);
        $this->post(route('admin.users.password-reset', $user))->assertSessionHasErrors('reset');
        Notification::assertCount(1);
        $expired = Password::broker('users')->createToken($user);
        $this->travel(31)->minutes();
        $this->assertFalse(app(PasswordResetService::class)->reset($user->email, $expired, 'NewPassword123!'));
        $token = Password::broker('users')->createToken($inactive);
        $this->assertFalse(app(PasswordResetService::class)->reset($inactive->email, $token, 'NewPassword123!'));
    }

    public function test_profile_change_revokes_pending_reset_and_updates_password(): void
    {
        $user = $this->person('Profile');
        $token = Password::broker('users')->createToken($user);
        $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'LegacyPassword123', 'password' => 'NoSymbol12345', 'password_confirmation' => 'NoSymbol12345'])->assertSessionHasErrors('password');
        $this->put(route('profile.password'), ['current_password' => 'LegacyPassword123', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'])->assertSessionHas('success');
        $this->assertFalse(Password::broker('users')->tokenExists($user, $token));
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_admin_edit_policy_and_revocation(): void
    {
        $admin = $this->person('Admin', 'admin');
        $user = $this->person('Target');
        $token = Password::broker('users')->createToken($user);
        $data = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => 'user', 'opd_id' => $user->opd_id, 'active' => 1, 'password' => 'NoSymbol12345'];
        $this->actingAs($admin)->post(route('admin.user'), $data)->assertSessionHasErrors('password');
        $this->post(route('admin.user'), array_replace($data, ['password' => 'NewPassword123!']))->assertRedirect(route('admin.users.index'));
        $this->assertFalse(Password::broker('users')->tokenExists($user, $token));
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_database_sessions_are_deleted_and_new_link_replaces_old_token(): void
    {
        config(['app.url' => 'https://asetra.example.test']);
        Notification::fake();
        $user = $this->person('Target');
        $service = app(PasswordResetService::class);
        $oldToken = Password::broker('users')->createToken($user);
        $this->travel(61)->seconds();
        $this->assertSame('sent', $service->send($user->email));
        $this->assertFalse(Password::broker('users')->tokenExists($user, $oldToken));
        $token = null;
        Notification::assertSentOnDemand(ResetPasswordLink::class, function ($notification, $channels, $notifiable) use (&$token) {
            $token = basename(parse_url($notification->url, PHP_URL_PATH));

            return true;
        });
        $other = $this->person('Other');
        DB::table('sessions')->insert([
            ['id' => 'target-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'other-session', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()],
        ]);
        // Only the service uses the database session configuration in this test.
        config(['session.driver' => 'database']);
        $this->assertTrue($service->reset($user->email, $token, 'NewPassword123!'));
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session']);
    }
}
