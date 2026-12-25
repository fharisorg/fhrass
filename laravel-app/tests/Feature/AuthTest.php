<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_working_token_that_logout_revokes(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user', ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
            ->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->assertSame(0, PersonalAccessToken::count());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_remember_extends_the_token_lifetime(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'password'];

        $this->postJson('/api/login', $credentials)->assertOk();
        $this->postJson('/api/login', [...$credentials, 'remember' => true])->assertOk();

        $expiries = PersonalAccessToken::orderBy('id')->get()->pluck('expires_at');
        $this->assertTrue($expiries[0]->equalTo(now()->addDay()));
        $this->assertTrue($expiries[1]->equalTo(now()->addDays(30)));
    }

    public function test_wrong_password_and_unknown_email_give_the_same_error(): void
    {
        $user = User::factory()->create();

        foreach ([$user->email, 'nobody@example.com'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.email', [__('auth.failed')]);
        }
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/api/login')->assertUnprocessable();
        }
        $this->postJson('/api/login')->assertTooManyRequests();
    }
}
