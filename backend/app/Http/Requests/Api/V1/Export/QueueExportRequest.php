<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Export;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Queues a large workbook build. Only the complete workload schedule is queued:
 * faculty and section exports stay small enough to stream directly.
 */
final class QueueExportRequest extends FormRequest
{
    public const array SCOPES = ['complete'];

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
            'scope' => ['required', 'string', Rule::in(self::SCOPES)],
            'version' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function versionId(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }
}
