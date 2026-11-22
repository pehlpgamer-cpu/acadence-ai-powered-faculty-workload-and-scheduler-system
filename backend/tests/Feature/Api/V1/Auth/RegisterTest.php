<?php

declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Models\User;
use App\Utils\Api;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\seed;

beforeEach(fn () => seed(RolePermissionSeeder::class));

test('a user can register and receive a Sanctum token', function () {
    $response = $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/register'),
        [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'S7rong-and-Unique!Password',
            'password_confirmation' => 'S7rong-and-Unique!Password',
            'device_name' => 'test suite',
        ],
    );

    $response
        ->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('message', 'Registered successfully')
        ->assertJsonStructure(['data' => ['access_token', 'token_type']]);

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    expect(Hash::check('S7rong-and-Unique!Password', $user->password))->toBeTrue();
    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->getKey(),
        'name' => 'test suite',
    ]);
});

test('registration validates duplicate email addresses', function () {
    User::factory()->create(['email' => 'test@example.com']);

    $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/register'),
        [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'S7rong-and-Unique!Password',
            'password_confirmation' => 'S7rong-and-Unique!Password',
        ],
    )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('self-registration assigns the professor role', function () {
    $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/register'),
        [
            'name' => 'New Professor',
            'email' => 'professor@example.com',
            'password' => 'S7rong-and-Unique!Password',
            'password_confirmation' => 'S7rong-and-Unique!Password',
        ],
    )->assertOk();

    $user = User::query()->where('email', 'professor@example.com')->firstOrFail();

    expect($user->getRoleNames()->all())->toBe(['professor']);
});
