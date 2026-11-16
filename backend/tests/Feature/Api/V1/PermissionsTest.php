<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Models\Building;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission as PermissionModel;

use function Pest\Laravel\seed;

test('authenticated users cannot list protected resources without permission', function (string $uri): void {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson($uri)->assertForbidden();
})->with([
    '/api/v1/users',
    '/api/v1/buildings',
]);

test('users permission allows listing users', function (): void {
    $user = User::factory()->create();
    PermissionModel::findOrCreate(Permission::ViewAnyUser->value);
    $user->givePermissionTo(Permission::ViewAnyUser->value);
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/users')->assertOk();
});

test('building permission allows viewing a building', function (): void {
    $user = User::factory()->create();
    $building = Building::factory()->create();
    PermissionModel::findOrCreate(Permission::ViewBuilding->value);
    $user->givePermissionTo(Permission::ViewBuilding->value);
    Sanctum::actingAs($user);

    $this->getJson("/api/v1/buildings/{$building->getRouteKey()}")->assertOk();
});

test('a user can patch and replace their own account without an assigned permission', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->patchJson("/api/v1/users/{$user->getRouteKey()}", [
        'name' => 'Patched Name',
    ])->assertOk();

    $this->putJson("/api/v1/users/{$user->getRouteKey()}", [
        'name' => 'Replacement Name',
        'email' => 'replacement@example.com',
        'password' => 'replacement-password',
    ])->assertOk();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Replacement Name',
        'email' => 'replacement@example.com',
    ]);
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

test('user permissions allow editing another account', function (Permission $permission, string $method): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    PermissionModel::findOrCreate($permission->value);
    $user->givePermissionTo($permission->value);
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
    'replace' => [Permission::ReplaceUser, 'PUT'],
    'update' => [Permission::UpdateUser, 'PATCH'],
]);

test('put replaces a building while patch updates selected fields', function (): void {
    $user = User::factory()->create();
    $building = Building::factory()->create();
    PermissionModel::findOrCreate(Permission::ReplaceBuilding->value);
    PermissionModel::findOrCreate(Permission::UpdateBuilding->value);
    $user->givePermissionTo(Permission::ReplaceBuilding->value);
    Sanctum::actingAs($user);

    $uri = "/api/v1/buildings/{$building->getRouteKey()}";

    $this->putJson($uri, [
        'name' => 'Replacement Building',
        'floors' => 5,
        'rooms' => 50,
        'google_map_link' => null,
    ])->assertOk();

    $this->patchJson($uri, ['rooms' => 25])->assertForbidden();

    $user->givePermissionTo(Permission::UpdateBuilding->value);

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
    PermissionModel::findOrCreate(Permission::ReplaceBuilding->value);
    $user->givePermissionTo(Permission::ReplaceBuilding->value);
    Sanctum::actingAs($user);

    $this->putJson("/api/v1/buildings/{$building->getRouteKey()}", [
        'name' => 'Incomplete Replacement',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['floors', 'rooms', 'google_map_link']);
});

test('permission seeder assigns access through roles', function (): void {
    seed([RoleSeeder::class, PermissionSeeder::class]);

    $registrar = Role::findByName('registrar');
    $professor = Role::findByName('professor');

    expect($registrar->hasPermissionTo(Permission::DeleteUser->value))->toBeTrue()
        ->and($professor->hasPermissionTo(Permission::ViewBuilding->value))->toBeTrue()
        ->and($professor->hasPermissionTo(Permission::DeleteBuilding->value))->toBeFalse();
});
