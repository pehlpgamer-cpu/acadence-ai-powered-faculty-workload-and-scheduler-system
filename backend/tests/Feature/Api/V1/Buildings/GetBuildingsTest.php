<?php

declare(strict_types=1);

use App\Enums\ApiVersion;
use App\Enums\Endpoint;
use App\Enums\Permission;
use App\Models\User;
use App\Utils\Api;
use Database\Seeders\BuildingSeeder;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission as PermissionModel;

use function Pest\Laravel\getJson;
use function Pest\Laravel\seed;

beforeEach(function (): void {
    $user = User::factory()->create();
    PermissionModel::findOrCreate(Permission::ViewAnyBuilding->value);
    PermissionModel::findOrCreate(Permission::ViewBuilding->value);
    $user->givePermissionTo([
        Permission::ViewAnyBuilding->value,
        Permission::ViewBuilding->value,
    ]);

    Sanctum::actingAs($user);
});

describe('Single', function () {
    test('record that exist', function () {
        seed(BuildingSeeder::class);
        $response = getJson(Api::uriPath(ApiVersion::V1, Endpoint::Buildings, '/0192f8a0-7b31-7c21-8d00-000000000003'));

        $response
            ->assertOk()
            ->assertJsonPath('data.attributes.name', 'CAS')
            ->assertJsonPath('data.attributes.floors', 2)
            ->assertJsonPath('data.attributes.rooms', 24);
    });

    test('non-existent record', function () {
        seed(BuildingSeeder::class);
        $response = getJson(Api::uriPath(ApiVersion::V1, Endpoint::Buildings, '/01a19f69-2176-7f45-aa24-500a3ced2619'));

        $response
            ->assertNotFound();
    });

});

describe('List', function () {
    test('empty query parameters', function () {
        seed(BuildingSeeder::class);
        $response = getJson(Api::uriPath(ApiVersion::V1, Endpoint::Buildings));

        $response
            ->assertOk()
            ->assertJsonCount(6, 'data');
    });

});
