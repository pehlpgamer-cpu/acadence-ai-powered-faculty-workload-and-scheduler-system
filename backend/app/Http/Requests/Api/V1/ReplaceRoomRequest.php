<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT: full replacement of the editable representation, so every field is required.
 */
class ReplaceRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room
            && ($this->user()?->can('replace', $room) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'capacity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'name' => ['required', 'string', 'max:32'],
            'room_type_id' => ['required', 'uuid', 'exists:room_types,id'],
            'building_id' => ['required', 'uuid', 'exists:buildings,id'],
        ];
    }
}
