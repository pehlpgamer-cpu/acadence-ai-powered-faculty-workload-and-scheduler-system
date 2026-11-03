<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:32'],
            'room_type_id' => ['required', 'uuid', 'exists:room_types,id'],
            'building_id' => ['required', 'uuid', 'exists:buildings,id'],
        ];
    }
}
