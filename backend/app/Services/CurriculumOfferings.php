<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CollegeSection;
use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;

final class CurriculumOfferings
{
    public static function matchingCourses(CollegeSection $section): Builder
    {
        return Course::query()->whereIn('id', function ($query) use ($section): void {
            $query->select('course_id')->from('curriculum_placements')
                ->where('curriculum_version_id', $section->curriculum_version_id)
                ->where('college_year', $section->college_year)
                ->where('semester', $section->academicTerm?->semester);
        });
    }
}
