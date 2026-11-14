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

test('permission seeder assigns access through roles', function (): void {
    seed([RoleSeeder::class, PermissionSeeder::class]);

    $registrar = Role::findByName('registrar');
    $professor = Role::findByName('professor');

    expect($registrar->hasPermissionTo(Permission::DeleteUser->value))->toBeTrue()
        ->and($professor->hasPermissionTo(Permission::ViewBuilding->value))->toBeTrue()
        ->and($professor->hasPermissionTo(Permission::DeleteBuilding->value))->toBeFalse();
});
