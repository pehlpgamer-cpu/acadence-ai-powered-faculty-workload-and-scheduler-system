<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Building;

use App\Models\Building;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplaceBuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $building = $this->route('building');

        return $building instanceof Building
            && ($this->user()?->can('replace', $building) ?? false);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:1',
                'max:32',
                Rule::unique(Building::class, 'name')->ignore($this->route('building')),
            ],
            'floors' => ['required', 'integer:strict', 'min:1', 'max:10'],
            'rooms' => ['required', 'integer:strict', 'min:1', 'max:100'],
            'google_map_link' => ['present', 'nullable', 'string', 'active_url', 'max:255'],
        ];
    }
}
