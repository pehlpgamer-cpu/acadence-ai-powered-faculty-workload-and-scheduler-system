<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Building;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule as R;

class StoreBuildingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Building::class) ?? false;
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
                R::required(),
                R::string(),
                R::unique(Building::class, 'name'),
                'min:1',
                'max:32',
            ],
            'floors' => [
                R::required(),
                'integer:strict',
                'min:1',
                'max:10',
            ],
            'rooms' => [
                R::required(),
                'integer:strict',
                'min:1',
                'max:100',
            ],
            'google_map_link' => [
                R::nullable(),
                R::string(),
                R::activeUrl(),
                'max:255',
            ],
        ];
    }
}
