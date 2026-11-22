<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\CourseRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseRoomRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', CourseRoom::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'uuid', Rule::exists('courses', 'id')->withoutTrashed()],
            'room_id' => ['required', 'uuid', Rule::exists('rooms', 'id')->withoutTrashed()],
            'priority' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
