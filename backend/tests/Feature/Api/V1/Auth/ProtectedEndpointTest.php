<?php declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Utils\Api;
use Database\Seeders\UserSeeder;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;
use function Pest\Laravel\withToken;



test('Unauthenticated user', function() {
    seed(UserSeeder::class);
    $response = getJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/me'));
    
    
    $response
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
        
});



test('Authenticated user', function () {
    $this->seed(UserSeeder::class);

    // Authenticate
    $loginResponse = $this->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/login'),
        [
            'email' => 'admin@email.com',
            'password' => 'Password-1234567890',
        ]
    );

    $loginResponse
        ->assertOk()
        ->assertJsonPath('data.token_type', 'bearer')
        ->assertJsonPath('data.expires_in', 3600)
        ->assertJsonPath('message', 'Login successful');

    $token = $loginResponse->json('data.access_token');

    expect($token)->not->toBeNull();

    // Access protected endpoint
    $meResponse = $this
        ->withToken($token)
        ->getJson(
            Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/me')
        );

    $meResponse
        ->assertOk()
        ->assertJsonPath('data.email', 'admin@email.com');
});





