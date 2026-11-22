<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Dashboard;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;

final class ShowDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Abilities::DASHBOARD_SHOW);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /** Queue and export health is shown to people who can read the audit log. */
    public function withOperations(): bool
    {
        return (bool) $this->user()?->can(Abilities::AUDIT_LOGS_INDEX);
    }
}
