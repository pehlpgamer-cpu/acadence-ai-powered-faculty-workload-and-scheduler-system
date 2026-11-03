<?php declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Utils\Api;
use Database\Seeders\UserSeeder;

use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;

test('New account ', function() {
    seed(UserSeeder::class);

    $registerResponse = postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/register'),
        [
            "name" => "test-name",
            "email" => "test@example.com",
            "password" => "E7pRzHUgrBC0EJ^",
            "password_confirmation" => "E7pRzHUgrBC0EJ^"
        ]
    );

    $registerResponse
        ->assertOk()
        ->assertJsonPath('data.token_type', 'bearer')
        ->assertJsonPath('data.expires_in', 3600)
        ->assertJsonPath('message', 'Registered successfully');

    $token = $registerResponse->json('data.access_token');

    expect($token)->not->toBeNull();
});

test('Existing account', function () {
    $this->seed(UserSeeder::class);

    $registerResponse = $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/register'),
        [
            "name" => "admin",
            "email" => "admin@email.com",
            "password" => "Calzone2-Snaking2-Bonnet4-Tighten4",
            "password_confirmation" => "Calzone2-Snaking2-Bonnet4-Tighten4"
        ]
    );

    
    // TODO: must follow OWASP standards
    $registerResponse
        ->assertUnprocessable()
        ->assertJsonPath('message', 'The email has already been taken.')
        ->assertJsonPath('errors.email.0', 'The email has already been taken.'); //!FIX: returns null...

});







