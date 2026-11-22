<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Building;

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
        $building = $this->route('building');

        return $building instanceof Building
            && ($this->user()?->can('update', $building) ?? false);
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
                R::required(),
                R::string(),
                R::unique(Building::class, 'name')->ignore($this->route('building')),
                'min:1',
                'max:32',
            ],
            'floors' => [
                R::sometimes(),
                R::required(),
                'integer:strict',
                'min:1',
                'max:10',
            ],
            'rooms' => [
                R::sometimes(),
                R::required(),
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
        ];
    }
}
