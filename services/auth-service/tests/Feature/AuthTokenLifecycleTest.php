<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\TokenService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AuthTokenLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_can_refresh_and_logout_tokens(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        $user->roles()->attach(Role::query()->where('name', 'customer')->firstOrFail()->id);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $accessToken = (string) $loginResponse->json('data.tokens.access_token');
        $refreshToken = (string) $loginResponse->json('data.tokens.refresh_token');

        $refreshResponse = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $refreshResponse->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/v1/auth/logout', [
            'refresh_token' => $refreshToken,
        ], [
            'Authorization' => 'Bearer '.$accessToken,
        ])->assertOk();

        /** @var TokenService $tokenService */
        $tokenService = app(TokenService::class);
        $validation = $tokenService->validateAccessToken($accessToken);

        $this->assertFalse($validation['valid']);
    }

    public function test_internal_token_validation_endpoint_returns_user_payload(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        $user->roles()->attach(Role::query()->where('name', 'customer')->firstOrFail()->id);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $accessToken = (string) $loginResponse->json('data.tokens.access_token');

        $response = $this->postJson('/internal/v1/tokens/validate', [], [
            'Authorization' => 'Bearer '.$accessToken,
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'roles' => ['customer'],
                ],
            ]);
    }
}
