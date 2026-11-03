<?php declare(strict_types=1);
use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Utils\Api;
use Database\Seeders\UserSeeder;


use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;




test('Invalid credentials', function () {
    seed(UserSeeder::class);

    $registerResponse = postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/login'),
        [
            "email" => "amin@email.com",
            "password" => "Clzone2-Snaking2-Bonnet4-Tighten4",   
        ]
    );

    $registerResponse
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid credentials');

    $token = $registerResponse->json('data.access_token');

});

test('valid credentials', function () {
    seed(UserSeeder::class);

    $registerResponse = postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/login'),
        [
            "email" => "admin@email.com",
            "password" => "Calzone2-Snaking2-Bonnet4-Tighten4",
        ]
    );

    $registerResponse
        ->assertOk()
        ->assertJsonPath('data.token_type', 'bearer')
        ->assertJsonPath('data.expires_in', 3600)
        ->assertJsonPath('message', 'Login successful');

    $token = $registerResponse->json('data.access_token');
    expect($token)->not->toBeNull();
});