<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\Building;
use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\WorkloadType;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

test('schedule writes reject overlaps and unavailable periods and permit adjacent sessions', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create()->assignRole('registrar');
    $faculty = User::factory()->create()->assignRole('professor');
    $term = AcademicTerm::factory()->create();
    Sanctum::actingAs($registrar);

    $url = '/api/v1/workload-schedules';
    $entry = [
        'academic_term_id' => $term->id,
        'faculty_id' => $faculty->id,
        'workload_type_id' => WorkloadType::factory()->create()->id,
        'day' => 'mon',
        'time_start' => '08:00',
        'time_end' => '09:00',
        'is_on_site' => false,
    ];
    $window = "/api/v1/academic-terms/{$term->id}/scheduling-windows";
    $this->postJson($window, [
        'kind' => 'unavailable', 'faculty_id' => $faculty->id, 'day' => 'mon',
        'time_start' => '10:00', 'time_end' => '11:00',
    ])->assertCreated();
    $this->postJson($url, $entry)->assertCreated();
    $this->postJson($url, [...$entry, 'time_start' => '08:30'])->assertUnprocessable()->assertJsonValidationErrors('faculty_id');
    $this->postJson($url, [...$entry, 'time_start' => '09:00', 'time_end' => '10:00'])->assertCreated();
    $this->postJson($url, [...$entry, 'time_start' => '10:00', 'time_end' => '11:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('faculty_id');
    $this->postJson($url, [...$entry, 'day' => 'tue', 'is_on_site' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('room_id');

    $research = "/api/v1/academic-terms/{$term->id}/faculty/{$faculty->id}/research-activities";
    $activity = [
        'title' => 'Research', 'credited_workload' => 1,
        'blocks' => [['day' => 'mon', 'time_start' => '08:00', 'time_end' => '09:00']],
    ];
    $this->postJson($research, $activity)->assertUnprocessable()->assertJsonValidationErrors('blocks.0');
    $activity['blocks'][0]['day'] = 'tue';
    $this->postJson($research, $activity)->assertCreated();
    $this->postJson($url, [...$entry, 'day' => 'tue'])->assertUnprocessable()->assertJsonValidationErrors('faculty_id');
});

test('room and section overlaps and room requirements are blocking', function (): void {
    $this->seed(RolePermissionSeeder::class);
    Sanctum::actingAs(User::factory()->create()->assignRole('registrar'));
    $first = User::factory()->create()->assignRole('professor');
    $second = User::factory()->create()->assignRole('professor');
    $type = RoomType::query()->create(['type' => 'Lecture']);
    $building = Building::factory()->create();
    $room = Room::query()->create([
        'name' => 'Room A', 'capacity' => 40, 'room_type_id' => $type->id, 'building_id' => $building->id,
    ]);
    $otherRoom = Room::query()->create([
        'name' => 'Room B', 'capacity' => 1, 'room_type_id' => $type->id, 'building_id' => $building->id,
    ]);
    $offering = CourseOffering::factory()->create(['required_room_type_id' => $type->id]);
    $offering->collegeSection()->update(['student_quantity' => 25]);
    $otherOffering = CourseOffering::factory()->create([
        'academic_term_id' => $offering->academic_term_id,
        'college_section_id' => $offering->college_section_id,
        'course_id' => Course::factory(),
    ]);
    $url = '/api/v1/workload-schedules';
    $entry = [
        'academic_term_id' => $offering->academic_term_id,
        'faculty_id' => $first->id,
        'workload_type_id' => WorkloadType::factory()->create()->id,
        'course_offering_id' => $offering->id,
        'room_id' => $room->id,
        'day' => 'mon',
        'time_start' => '08:00',
        'time_end' => '09:00',
        'is_on_site' => true,
    ];
    $this->postJson($url, [...$entry, 'room_id' => $otherRoom->id])
        ->assertUnprocessable()->assertJsonValidationErrors('room_id');
    $this->postJson($url, $entry)->assertCreated();
    $this->postJson($url, [...$entry, 'faculty_id' => $second->id, 'course_offering_id' => $otherOffering->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['room_id', 'course_offering_id']);

    $this->postJson('/api/v1/faculty-courses', ['course_id' => $offering->course_id, 'faculty_id' => $first->id])
        ->assertCreated();
    $this->postJson($url, [...$entry, 'faculty_id' => $second->id, 'day' => 'tue'])
        ->assertUnprocessable()->assertJsonValidationErrors('faculty_id');
});
