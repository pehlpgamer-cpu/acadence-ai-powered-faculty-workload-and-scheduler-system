<?php

declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Models\User;
use App\Utils\Api;
use Database\Seeders\RolePermissionSeeder;

use function Pest\Laravel\seed;

beforeEach(fn () => seed(RolePermissionSeeder::class));

test('valid credentials issue a Sanctum token', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $response = $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/login'),
        [
            'email' => 'user@example.com',
            'password' => 'password',
            'device_name' => 'mobile app',
        ],
    );

    $response
        ->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('message', 'Login successful')
        ->assertJsonStructure(['data' => ['access_token', 'token_type']]);

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->getKey(),
        'name' => 'mobile app',
    ]);
});

test('invalid credentials do not issue a token', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/login'),
        [
            'email' => 'user@example.com',
            'password' => 'incorrect-password',
        ],
    )
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid credentials');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
