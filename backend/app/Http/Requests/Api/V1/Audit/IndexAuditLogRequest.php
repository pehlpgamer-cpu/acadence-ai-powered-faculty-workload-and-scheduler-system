<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Audit;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorizes here (not in the controller) so a 403 comes before any 422.
 */
final class IndexAuditLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Abilities::AUDIT_LOGS_INDEX);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter.action' => ['sometimes', 'string', 'max:60'],
            'filter.actor_id' => ['sometimes', 'integer'],
            'filter.academic_term_id' => ['sometimes', 'uuid'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
