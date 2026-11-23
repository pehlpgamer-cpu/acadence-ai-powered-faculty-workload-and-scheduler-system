<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\AcademicTerm;
use App\Models\CollegeSection;
use App\Models\CourseOffering;
use App\Services\CurriculumOfferings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class SectionOfferingController
{
    public function index(CollegeSection $collegeSection): JsonResponse
    {
        Gate::authorize('create', CourseOffering::class);
        $existing = $collegeSection->offerings()->pluck('id', 'course_id');
        $courses = CurriculumOfferings::matchingCourses($collegeSection)->orderBy('course_code')->get()
            ->map(fn ($course) => [
                'course_id' => $course->id,
                'course_code' => $course->course_code,
                'course_description' => $course->course_description,
                'required_minutes' => $course->weekly_minutes,
                'offering_id' => $existing->get($course->id),
            ]);

        return response()->json(['data' => $courses, 'curriculum_version_id' => $collegeSection->curriculum_version_id]);
    }

    public function store(Request $request, CollegeSection $collegeSection): JsonResponse
    {
        Gate::authorize('create', CourseOffering::class);
        $input = $request->validate([
            'curriculum_version_id' => ['required', 'uuid'],
            'course_ids' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'course_ids.*' => ['required', 'uuid', 'distinct'],
        ]);

        return DB::transaction(function () use ($collegeSection, $input): JsonResponse {
            $term = AcademicTerm::query()->whereKey($collegeSection->academic_term_id)->lockForUpdate()->first();
            $section = CollegeSection::query()->lockForUpdate()->findOrFail($collegeSection->id);
            if ($term === null || $term->isArchived() || $section->academic_term_id !== $term->id) {
                throw ValidationException::withMessages(['academic_term_id' => 'Choose a section in an active academic term.']);
            }
            if ($section->curriculum_version_id !== $input['curriculum_version_id']) {
                throw ValidationException::withMessages(['curriculum_version_id' => 'The section curriculum changed. Refresh the preview.']);
            }
            if (CurriculumOfferings::matchingCourses($section)->whereIn('id', $input['course_ids'])->count() !== count($input['course_ids'])) {
                throw ValidationException::withMessages(['course_ids' => 'Some selected courses no longer match this section. Refresh the preview.']);
            }

            $result = ['created' => [], 'already_offered' => []];
            foreach ($input['course_ids'] as $courseId) {
                $offering = $section->offerings()->firstOrCreate(['course_id' => $courseId]);
                $result[$offering->wasRecentlyCreated ? 'created' : 'already_offered'][] = [
                    'id' => $offering->id, 'course_id' => $courseId,
                ];
            }

            return response()->json($result);
        }, 2);
    }
}
