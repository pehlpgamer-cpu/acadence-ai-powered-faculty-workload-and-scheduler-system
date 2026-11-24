<?php

declare(strict_types=1);

use App\Permissions\V1\Abilities;
use App\Models\Building;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission as PermissionModel;

use function Pest\Laravel\seed;

test('authenticated users cannot list protected resources without permission', function (string $uri): void {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson($uri)->assertForbidden();
})->with([
    '/api/v1/users',
    '/api/v1/buildings',
    '/api/v1/roles',
    '/api/v1/rooms',
    '/api/v1/room-types',
    '/api/v1/genders',
    '/api/v1/courses',
    '/api/v1/college-sections',
    '/api/v1/workload-types',
    '/api/v1/workload-schedules',
]);

test('users permission allows listing users', function (): void {
    $user = User::factory()->create();
    PermissionModel::findOrCreate(Abilities::USERS_INDEX);
    $user->givePermissionTo(Abilities::USERS_INDEX);
    Sanctum::actingAs($user);

    $first = User::factory()->create(['name' => 'Sample Alpha']);
    $second = User::factory()->create(['name' => 'Sample Bravo']);

    $this->getJson('/api/v1/users')->assertOk();
    $this->getJson('/api/v1/users?filter[name]=Sample&sort=-name')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $second->id)
        ->assertJsonPath('data.1.id', $first->id)
        ->assertJsonMissingPath('data.0.password');
});

test('building permission allows viewing a building', function (): void {
    $user = User::factory()->create();
    $building = Building::factory()->create();
    PermissionModel::findOrCreate(Abilities::BUILDINGS_SHOW);
    $user->givePermissionTo(Abilities::BUILDINGS_SHOW);
    Sanctum::actingAs($user);

    $this->getJson("/api/v1/buildings/{$building->getRouteKey()}")->assertOk();
});

test('owner permissions let a user patch and replace their own account', function (): void {
    $user = User::factory()->create();
    PermissionModel::findOrCreate(Abilities::USERS_OWNER_UPDATE);
    PermissionModel::findOrCreate(Abilities::USERS_OWNER_REPLACE);
    $user->givePermissionTo([Abilities::USERS_OWNER_UPDATE, Abilities::USERS_OWNER_REPLACE]);
    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/users/{$user->getRouteKey()}", [
        'name' => 'Patched Name',
    ])->assertOk()->assertJsonPath('data.attributes.name', 'Patched Name');

    $this->putJson("/api/v1/users/{$user->getRouteKey()}", [
        'name' => 'Replacement Name',
        'email' => 'replacement@example.com',
        'password' => 'replacement-password',
    ])->assertOk();

    $this->patchJson("/api/v1/users/{$user->refresh()->public_id}", [
        'first_name' => 'Structured', 'last_name' => 'Name', 'major' => 'Computing',
        'birth_date' => '1990-07-01', 'workload_hours' => 900, 'approved_at' => '2026-01-01',
    ])->assertOk()
        ->assertJsonPath('data.attributes.name', 'Structured Name')
        ->assertJsonPath('data.attributes.major', 'Computing')
        ->assertJsonPath('data.attributes.workload_hours', 0)
        ->assertJsonPath('data.attributes.approved_at', null);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Structured Name',
        'email' => 'replacement@example.com',
    ]);
});

test('a user without owner permissions cannot edit their own account', function (): void {
    $user = User::factory()->create(['name' => 'Original Name']);
    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/users/{$user->getRouteKey()}", ['name' => 'Changed'])->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Original Name']);
});

test('a user cannot edit another account without permission', function (string $method): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    Sanctum::actingAs($user);

    $this->json($method, "/api/v1/users/{$otherUser->getRouteKey()}", [
        'name' => 'Unauthorized Name',
        'email' => 'unauthorized@example.com',
        'password' => 'unauthorized-password',
    ])->assertForbidden();
})->with(['PUT', 'PATCH']);

test('user permissions allow editing another account', function (string $permission, string $method): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    PermissionModel::findOrCreate($permission);
    $user->givePermissionTo($permission);
    Sanctum::actingAs($user);

    $payload = $method === 'PUT'
        ? [
            'name' => 'Managed Replacement',
            'email' => 'managed@example.com',
            'password' => 'managed-password',
        ]
        : ['name' => 'Managed Update'];

    $this->json($method, "/api/v1/users/{$otherUser->getRouteKey()}", $payload)
        ->assertOk();
})->with([
    'replace' => [Abilities::USERS_REPLACE, 'PUT'],
    'update' => [Abilities::USERS_UPDATE, 'PATCH'],
]);

test('put replaces a building while patch updates selected fields', function (): void {
    $user = User::factory()->create();
    $building = Building::factory()->create();
    PermissionModel::findOrCreate(Abilities::BUILDINGS_REPLACE);
    PermissionModel::findOrCreate(Abilities::BUILDINGS_UPDATE);
    $user->givePermissionTo(Abilities::BUILDINGS_REPLACE);
    Sanctum::actingAs($user);

    $uri = "/api/v1/buildings/{$building->getRouteKey()}";

    $this->putJson($uri, [
        'name' => 'Replacement Building',
        'floors' => 5,
        'rooms' => 50,
        'google_map_link' => null,
    ])->assertOk();

    $this->patchJson($uri, ['rooms' => 25])->assertForbidden();

    $user->givePermissionTo(Abilities::BUILDINGS_UPDATE);

    $this->patchJson($uri, ['rooms' => 25])->assertOk();

    $this->assertDatabaseHas('buildings', [
        'id' => $building->id,
        'name' => 'Replacement Building',
        'floors' => 5,
        'rooms' => 25,
        'google_map_link' => null,
    ]);
});

test('put requires a complete building representation', function (): void {
    $user = User::factory()->create();
    $building = Building::factory()->create();
    PermissionModel::findOrCreate(Abilities::BUILDINGS_REPLACE);
    $user->givePermissionTo(Abilities::BUILDINGS_REPLACE);
    Sanctum::actingAs($user);

    $this->putJson("/api/v1/buildings/{$building->getRouteKey()}", [
        'name' => 'Incomplete Replacement',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['floors', 'rooms', 'google_map_link']);
});

test('permission seeder assigns access through roles', function (): void {
    seed(RolePermissionSeeder::class);

    $registrar = Role::findByName('registrar');
    $professor = Role::findByName('professor');

    expect($registrar->hasPermissionTo(Abilities::USERS_DELETE))->toBeTrue()
        ->and($professor->hasPermissionTo(Abilities::BUILDINGS_SHOW))->toBeTrue()
        ->and($professor->hasPermissionTo(Abilities::BUILDINGS_DELETE))->toBeFalse();
});
