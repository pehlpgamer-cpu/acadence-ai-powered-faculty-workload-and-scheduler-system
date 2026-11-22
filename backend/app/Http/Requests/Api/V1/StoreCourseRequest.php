<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Concerns\ValidatesCourse;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    use ValidatesCourse;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Course::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->courseRules(['required']);
    }
}
