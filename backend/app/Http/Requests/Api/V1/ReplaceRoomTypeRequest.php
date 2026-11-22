<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceRoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roomType = $this->route('room_type');

        return $roomType instanceof RoomType
            && ($this->user()?->can('replace', $roomType) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:32', Rule::unique('room_types', 'type')->ignore($this->route('room_type'))],
        ];
    }
}
