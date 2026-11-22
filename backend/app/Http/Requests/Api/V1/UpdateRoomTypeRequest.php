<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $roomType = $this->route('room_type');

        return $roomType instanceof RoomType
            && ($this->user()?->can('update', $roomType) ?? false);
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', 'string', 'max:32', Rule::unique('room_types', 'type')->ignore($this->route('room_type')?->id)],
        ];
    }
}
