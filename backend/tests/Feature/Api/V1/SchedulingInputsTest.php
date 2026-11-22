<?php

declare(strict_types=1);

use App\Models\AcademicTerm;
use App\Models\Building;
use App\Models\Course;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;

test('registrars maintain scoped availability and independent eligibility and priority', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $registrar = User::factory()->create()->assignRole('registrar');
    $faculty = User::factory()->create()->assignRole('professor');
    $room = Room::query()->create([
        'name' => 'Room 101', 'capacity' => 35,
        'building_id' => Building::factory()->create()->id,
        'room_type_id' => RoomType::query()->create(['type' => 'Lecture'])->id,
    ]);
    $course = Course::factory()->create();
    $term = AcademicTerm::factory()->create();
    $windows = "/api/v1/academic-terms/{$term->id}/scheduling-windows";
    $window = ['day' => 'mon', 'time_start' => '08:00', 'time_end' => '10:00'];

    Sanctum::actingAs($registrar);
    $this->postJson($windows, [...$window, 'kind' => 'operating'])->assertCreated();
    $this->postJson($windows, [...$window, 'kind' => 'unavailable', 'faculty_id' => $faculty->id])->assertCreated();
    $this->postJson($windows, [...$window, 'kind' => 'available', 'room_id' => $room->id])->assertCreated();
    $this->postJson($windows, [...$window, 'kind' => 'available'])->assertUnprocessable();
    $this->getJson($windows)->assertOk()->assertJsonCount(3, 'data');

    $eligibility = ['course_id' => $course->id, 'faculty_id' => $faculty->id];
    $facultyId = $this->postJson('/api/v1/faculty-courses', $eligibility)->assertCreated()->json('id');
    $this->deleteJson("/api/v1/faculty-courses/$facultyId")->assertNoContent();
    $this->postJson('/api/v1/faculty-courses', $eligibility)->assertCreated()->assertJsonPath('id', $facultyId);
    $roomId = $this->postJson('/api/v1/course-rooms', [
        'course_id' => $course->id, 'room_id' => $room->id, 'priority' => 2,
    ])->assertCreated()->json('id');
    $this->patchJson("/api/v1/course-rooms/$roomId", ['priority' => 0])->assertOk()->assertJsonPath('priority', 0);
    $term->archive();
    $this->postJson($windows, [...$window, 'kind' => 'operating'])->assertUnprocessable();

    Sanctum::actingAs($faculty);
    $this->postJson('/api/v1/faculty-courses', $eligibility)->assertForbidden();
});
