<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Export;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Faculty-only timetable export. Exporters pick any faculty and version (drafts included);
 * faculty with only the owner ability get their own timetable from a released version.
 * Authorizes here (not in the controller) so a 403 comes before any 422.
 */
final class ExportFacultyScheduleRequest extends FormRequest
{
    public const int MAX_FACULTY = 200;

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }
        if ($user->can(Abilities::SCHEDULE_EXPORTS_FACULTY)) {
            return true;
        }

        $ids = Arr::wrap($this->query('faculty_ids', [$user->id]));

        return $user->can(Abilities::SCHEDULE_EXPORTS_OWNER_FACULTY)
            && count($ids) === 1
            && (string) reset($ids) === (string) $user->id;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['sometimes', 'integer', 'min:1'],
            'faculty_ids' => [Rule::requiredIf(fn (): bool => $this->canExportAnyFaculty()), 'array', 'min:1', 'max:'.self::MAX_FACULTY],
            'faculty_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'faculty_ids.required' => 'Pick at least one faculty member.',
            'faculty_ids.max' => 'Export at most '.self::MAX_FACULTY.' faculty members at a time.',
        ];
    }

    public function canExportAnyFaculty(): bool
    {
        return (bool) $this->user()?->can(Abilities::SCHEDULE_EXPORTS_FACULTY);
    }

    public function versionId(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }

    /** @return list<int> */
    public function facultyIds(): array
    {
        return array_values(array_map('intval', $this->validated('faculty_ids') ?? [$this->user()->id]));
    }
}
