<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Room::class) ?? false;
    }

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
