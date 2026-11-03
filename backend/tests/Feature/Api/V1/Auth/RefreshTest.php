<?php declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Utils\Api;
use Database\Seeders\UserSeeder;

use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;
use function Pest\Laravel\withToken;

test('Unauthenticated user', function() {
    seed(UserSeeder::class);
    $refreshResponse = postJson(Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/refresh'));
    
    
    $refreshResponse
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
        
});



test('Authenticated user', function () {
    $this->seed(UserSeeder::class);

    // Authenticate
    $loginResponse = postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/login'),
        [
            'email' => 'admin@email.com',
            'password' => 'Calzone2-Snaking2-Bonnet4-Tighten4',
        ]
    );

    $loginResponse
        ->assertOk()
        ->assertJsonPath('data.token_type', 'bearer')
        ->assertJsonPath('data.expires_in', 3600)
        ->assertJsonPath('message', 'Login successful');

    $token = $loginResponse->json('data.access_token');
    expect($token)->not->toBeNull();

    $refreshResponse = withToken($token)->postJson(
        Api::uriPath(ApiVersion::V1, Endpoint::Auth, '/refresh'));

    $refreshResponse
        ->assertOk()
        ->assertJsonPath('data.token_type', 'bearer')
        ->assertJsonPath('data.expires_in', 3600)
        ->assertJsonPath('message', 'Token refreshed');

    $token = $refreshResponse->json('data.access_token');
    expect($token)->not->toBeNull();

    
});





