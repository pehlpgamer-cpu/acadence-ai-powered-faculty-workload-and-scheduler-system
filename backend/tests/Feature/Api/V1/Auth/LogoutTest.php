<?php

declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Models\User;
use App\Utils\Api;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Auth;

use function Pest\Laravel\seed;

beforeEach(fn () => seed(RolePermissionSeeder::class));

test('logout requires authentication', function () {
    $this->postJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/logout'))
        ->assertUnauthorized();
});

test('logout revokes only the token used by the request', function () {
    $user = User::factory()->create();
    $currentToken = $user->createToken('current device');
    $otherToken = $user->createToken('other device');

    $this->withToken($currentToken->plainTextToken)
        ->postJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/logout'))
        ->assertOk()
        ->assertJsonPath('data', null)
        ->assertJsonPath('message', 'Successfully logged out');

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $currentToken->accessToken->getKey(),
    ]);
    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $otherToken->accessToken->getKey(),
    ]);

    Auth::forgetGuards();

    $this->withToken($currentToken->plainTextToken)
        ->getJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/me'))
        ->assertUnauthorized();

    Auth::forgetGuards();

    $this->withToken($otherToken->plainTextToken)
        ->getJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/me'))
        ->assertOk();
});
