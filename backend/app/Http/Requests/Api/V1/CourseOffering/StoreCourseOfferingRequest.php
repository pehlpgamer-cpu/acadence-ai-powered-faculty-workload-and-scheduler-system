<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\CourseOffering;

use App\Http\Concerns\ValidatesCourseOffering;
use App\Models\CourseOffering;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseOfferingRequest extends FormRequest
{
    use ValidatesCourseOffering;

    public function authorize(): bool
    {
        return $this->user()?->can('create', CourseOffering::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->offeringRules(['required'], creating: true);
    }
}
