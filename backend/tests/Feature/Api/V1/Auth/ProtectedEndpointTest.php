<?php

declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Models\User;
use App\Utils\Api;
use Database\Seeders\RolePermissionSeeder;

use function Pest\Laravel\seed;

beforeEach(fn () => seed(RolePermissionSeeder::class));

test('an unauthenticated request cannot access the current user', function () {
    $this->getJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/me'))
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('a Sanctum bearer token authenticates the current user', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test suite')->plainTextToken;

    $this->withToken($token)
        ->getJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/me'))
        ->assertOk()
        ->assertJsonPath('data.id', $user->getKey())
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonMissingPath('data.password');
});
