<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TestEnvironmentTest extends TestCase
{
    public function test_environment_is_isolated_before_database_refresh(): void
    {
        $this->assertTrue($this->app->runningUnitTests());
        $this->assertTrue((bool) $this->app->runningInConsole());
        $this->assertSame('testing', config('app.env'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame(4, (int) config('hashing.bcrypt.rounds'));
        $this->assertFalse($this->app->configurationIsCached());
        $this->assertFalse($this->app->routesAreCached());
    }

    public function test_csrf_is_still_enforced_outside_testing(): void
    {
        Route::middleware('web')->post('/_test/csrf-probe', fn () => response('CSRF valid'));
        $this->app->instance('env', 'local');
        try {
            $this->post('/_test/csrf-probe')->assertStatus(419);
            $token = session()->token();
            $this->withCookie(config('session.cookie'), session()->getId())
                ->post('/_test/csrf-probe', ['_token' => $token])->assertOk()->assertSee('CSRF valid');
        } finally {
            $this->app->instance('env', 'testing');
        }
    }
}
