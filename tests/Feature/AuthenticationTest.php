<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_revoke_token(): void
    {
        User::factory()->create([
            'email' => 'example@test.local',
            'password' => 'correct-horse-battery-staple',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'example@test.local',
            'password' => 'correct-horse-battery-staple',
        ])->assertOk()->json('data.token');

        $this->withToken($token)->getJson('/api/user')->assertOk()
            ->assertJsonPath('email', 'example@test.local');
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_invalid_credentials_do_not_create_tokens(): void
    {
        User::factory()->create(['email' => 'example@test.local']);

        $this->postJson('/api/auth/login', [
            'email' => 'example@test.local',
            'password' => 'wrong-password',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
