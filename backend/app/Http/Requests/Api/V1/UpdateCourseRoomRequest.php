<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\CourseRoom;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRoomRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $courseRoom = $this->route('entry');

        return $courseRoom instanceof CourseRoom
            && ($this->user()?->can('update', $courseRoom) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'priority' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
