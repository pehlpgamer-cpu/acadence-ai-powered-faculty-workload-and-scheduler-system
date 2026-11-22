<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Permissions\V1\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveSchedulingWindowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Abilities::SCHEDULING_WINDOWS_MANAGE);
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'in:operating,available,unavailable'],
            'faculty_id' => [
                'nullable', 'integer', 'prohibits:room_id',
                'prohibited_if:kind,operating',
                Rule::exists('users', 'id')->withoutTrashed(),
            ],
            'room_id' => [
                'nullable', 'uuid', 'prohibited_if:kind,operating',
                Rule::exists('rooms', 'id')->withoutTrashed(),
            ],
            'day' => ['required', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'time_start' => ['required', 'date_format:H:i'],
            'time_end' => ['required', 'date_format:H:i', 'after:time_start'],
        ];
    }

    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator): void {
                if ($this->input('kind') !== 'operating' && ! $this->filled('faculty_id') && ! $this->filled('room_id')) {
                    $validator->errors()->add('faculty_id', 'Select a faculty member or room.');
                }
            },
        ];
    }
}
