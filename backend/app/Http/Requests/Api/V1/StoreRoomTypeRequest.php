<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', RoomType::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:32', Rule::unique('room_types', 'type')],
        ];
    }
}