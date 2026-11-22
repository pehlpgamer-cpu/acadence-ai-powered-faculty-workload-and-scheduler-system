<?php

declare(strict_types=1);

use App\Const\RoleRecords;
use App\Models\AcademicTerm;
use App\Models\Gender;
use App\Models\User;
use App\Models\WorkloadSchedule;
use App\Permissions\V1\Abilities;
use App\Policies\Api\V1\WorkloadSchedulePolicy;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\seed;

const MATRIX_TERM_ID = '01a19e7a-0800-7c43-8a50-000000000001';

beforeEach(function (): void {
    seed(RolePermissionSeeder::class);
    // Schedules are listed per term, so the index needs one to exist.
    AcademicTerm::factory()->create(['id' => MATRIX_TERM_ID]);
});

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(RoleRecords::ROLES[$role]['name']);

    return $user;
}

function actingAsRole(string $role): User
{
    $user = userWithRole($role);
    Sanctum::actingAs($user);

    return $user;
}

dataset('every index', [
    '/api/v1/academic-terms',
    '/api/v1/programs',
    '/api/v1/users',
    '/api/v1/buildings',
    '/api/v1/roles',
    '/api/v1/rooms',
    '/api/v1/room-types',
    '/api/v1/genders',
    '/api/v1/courses',
    '/api/v1/course-offerings?filter[academic_term_id]='.MATRIX_TERM_ID,
    '/api/v1/college-sections?filter[academic_term_id]='.MATRIX_TERM_ID,
    '/api/v1/workload-types',
    '/api/v1/workload-schedules?filter[academic_term_id]='.MATRIX_TERM_ID,
]);

dataset('catalog index', [
    '/api/v1/academic-terms',
    '/api/v1/programs',
    '/api/v1/buildings',
    '/api/v1/rooms',
    '/api/v1/room-types',
    '/api/v1/genders',
    '/api/v1/courses',
    '/api/v1/course-offerings?filter[academic_term_id]='.MATRIX_TERM_ID,
    '/api/v1/college-sections?filter[academic_term_id]='.MATRIX_TERM_ID,
    '/api/v1/workload-types',
]);

dataset('restricted index', [
    '/api/v1/users',
    '/api/v1/roles',
    // Not workload-schedules: professors may list it, scoped to their own entries
    // (see Security\AccessScopeTest).
]);

describe('authentication boundary', function (): void {
    test('returns 401 when unauthenticated', function (string $uri): void {
        $this->getJson($uri)->assertUnauthorized();
    })->with('every index');

    test('returns 403 for an authenticated user without a role', function (string $uri): void {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson($uri)->assertForbidden();
    })->with('every index');
});

describe('read access', function (): void {
    test('registrar can list every resource', function (string $uri): void {
        actingAsRole('registrar');

        $this->getJson($uri)->assertOk();
    })->with('every index');

    test('dean can list every resource', function (string $uri): void {
        actingAsRole('dean');

        $this->getJson($uri)->assertOk();
    })->with('every index');

    test('professor can list catalog data', function (string $uri): void {
        actingAsRole('professor');

        $this->getJson($uri)->assertOk();
    })->with('catalog index');

    test('professor cannot list restricted data', function (string $uri): void {
        actingAsRole('professor');

        $this->getJson($uri)->assertForbidden();
    })->with('restricted index');

    test('professor can view only their own account', function (): void {
        $professor = actingAsRole('professor');
        $other = User::factory()->create();

        $this->getJson("/api/v1/users/{$professor->getRouteKey()}")->assertOk();
        $this->getJson("/api/v1/users/{$other->getRouteKey()}")->assertForbidden();
    });

    test('owner show requires both the grant and the ownership', function (): void {
        $policy = new WorkloadSchedulePolicy;
        $professor = userWithRole('professor');
        $noRole = User::factory()->create();

        $own = new WorkloadSchedule(['faculty_id' => (string) $professor->getKey()]);
        $foreign = new WorkloadSchedule(['faculty_id' => (string) User::factory()->create()->getKey()]);
        $noRoleOwn = new WorkloadSchedule(['faculty_id' => (string) $noRole->getKey()]);

        expect($policy->view($professor, $own))->toBeTrue()
            ->and($policy->view($professor, $foreign))->toBeFalse()
            ->and($policy->view($noRole, $noRoleOwn))->toBeFalse();
    });
});

describe('own account PATCH / PUT', function (): void {
    test('professor can PATCH their own account', function (): void {
        $professor = actingAsRole('professor');

        $this->patchJson("/api/v1/users/{$professor->getRouteKey()}", ['name' => 'My New Name'])
            ->assertOk();

        $this->assertDatabaseHas('users', ['id' => $professor->id, 'name' => 'My New Name']);
    });

    test('returns 403 when professor PATCHes someone else and nothing changes', function (): void {
        actingAsRole('professor');
        $other = User::factory()->create(['name' => 'Original Name']);

        $this->patchJson("/api/v1/users/{$other->getRouteKey()}", ['name' => 'Forbidden change'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Original Name']);
    });

    test('returns 403 when dean PUTs someone else and nothing changes', function (): void {
        actingAsRole('dean');
        $other = User::factory()->create(['name' => 'Original Name']);

        $this->putJson("/api/v1/users/{$other->getRouteKey()}", [
            'name' => 'Replacement',
            'email' => 'replacement@example.com',
            'password' => 'replacement-password',
        ])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Original Name']);
    });

    test('professor cannot delete accounts, including their own', function (): void {
        $professor = actingAsRole('professor');

        $this->deleteJson("/api/v1/users/{$professor->getRouteKey()}")->assertForbidden();

        $this->assertNotSoftDeleted($professor);
    });
});

describe('catalog writes', function (): void {
    test('dean cannot create, PATCH, PUT or delete', function (): void {
        actingAsRole('dean');
        $gender = Gender::factory()->create(['gender' => 'Original']);
        $uri = "/api/v1/genders/{$gender->getRouteKey()}";

        $this->postJson('/api/v1/genders', ['gender' => 'Dean Gender'])->assertForbidden();
        $this->patchJson($uri, ['gender' => 'Dean Patch'])->assertForbidden();
        $this->putJson($uri, ['gender' => 'Dean Put'])->assertForbidden();
        $this->deleteJson($uri)->assertForbidden();

        $this->assertDatabaseHas('genders', ['id' => $gender->id, 'gender' => 'Original']);
        $this->assertDatabaseMissing('genders', ['gender' => 'Dean Gender']);
    });

    test('registrar can create, PATCH and PUT', function (): void {
        actingAsRole('registrar');

        $id = $this->postJson('/api/v1/genders', ['gender' => 'Created'])
            ->assertCreated()
            ->json('data.id');

        $this->patchJson("/api/v1/genders/{$id}", ['gender' => 'Patched'])->assertOk();
        $this->putJson("/api/v1/genders/{$id}", ['gender' => 'Replaced'])->assertOk();

        $this->assertDatabaseHas('genders', ['id' => $id, 'gender' => 'Replaced']);
    });

    test('PATCH and PUT are separate permissions', function (): void {
        $user = User::factory()->create();
        $user->givePermissionTo(Abilities::GENDERS_UPDATE);
        Sanctum::actingAs($user);
        $gender = Gender::factory()->create(['gender' => 'Original']);
        $uri = "/api/v1/genders/{$gender->getRouteKey()}";

        $this->patchJson($uri, ['gender' => 'Patched'])->assertOk();
        $this->putJson($uri, ['gender' => 'Replaced'])->assertForbidden();

        $this->assertDatabaseHas('genders', ['id' => $gender->id, 'gender' => 'Patched']);
    });

    test('returns 422 when an authorized PUT omits a required field', function (): void {
        actingAsRole('registrar');
        $gender = Gender::factory()->create(['gender' => 'Original']);

        $this->putJson("/api/v1/genders/{$gender->getRouteKey()}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gender');
    });
});

describe('role assignment', function (): void {
    test('registration ignores a role in the payload', function (): void {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'S7rong-and-Unique!Password',
            'password_confirmation' => 'S7rong-and-Unique!Password',
            'role' => 'registrar',
        ])->assertOk();

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();

        expect($user->getRoleNames()->all())->toBe(['professor']);
    });

    test('registrar can create a user with a role', function (): void {
        actingAsRole('registrar');

        $this->postJson('/api/v1/users', [
            'name' => 'New Dean',
            'email' => 'dean@example.com',
            'password' => 'dean-password',
            'role' => 'dean',
        ])->assertCreated();

        expect(User::query()->where('email', 'dean@example.com')->firstOrFail()->hasRole('dean'))->toBeTrue();
    });

    test('a user created without a role becomes a professor', function (): void {
        actingAsRole('registrar');

        $this->postJson('/api/v1/users', [
            'name' => 'New Professor',
            'email' => 'new-prof@example.com',
            'password' => 'prof-password',
        ])->assertCreated();

        expect(User::query()->where('email', 'new-prof@example.com')->firstOrFail()->hasRole('professor'))->toBeTrue();
    });
});
