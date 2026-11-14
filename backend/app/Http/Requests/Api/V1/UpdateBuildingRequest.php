<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Building;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule as R;

class UpdateBuildingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('building')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                R::sometimes(),
                R::string(),
                R::unique(Building::class, 'name'),
                'min:1',
                'max:32',
            ],
            'floors' => [
                R::sometimes(),
                'integer:strict',
                'min:1',
                'max:10',
            ],
            'rooms' => [
                R::sometimes(),
                'integer:strict',
                'min:1',
                'max:100',
            ],
            'google_map_link' => [
                R::sometimes(),
                R::nullable(),
                R::string(),
                R::activeUrl(),
                'max:255',
            ],
            'deleted_at' => [
                R::sometimes(),
                R::nullable(),
                R::string(),
                'url',
                R::dateTime(),
            ],
        ];
    }
}
