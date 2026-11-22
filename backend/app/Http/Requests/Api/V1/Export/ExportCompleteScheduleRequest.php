<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Export;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Complete workload workbook: every faculty member and section of one term and version.
 * Authorizes here (not in the controller) so a 403 comes before any 422.
 */
final class ExportCompleteScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Abilities::SCHEDULE_EXPORTS_COMPLETE);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function versionId(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }
}
