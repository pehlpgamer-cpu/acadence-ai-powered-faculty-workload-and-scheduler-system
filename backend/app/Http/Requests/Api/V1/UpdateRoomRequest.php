<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room
            && ($this->user()?->can('update', $room) ?? false);
    }

    public function rules(): array
    {
        return [
            'capacity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'name' => ['sometimes', 'required', 'string', 'max:32'],
            'room_type_id' => ['sometimes', 'required', 'uuid', 'exists:room_types,id'],
            'building_id' => ['sometimes', 'required', 'uuid', 'exists:buildings,id'],
        ];
    }
}
