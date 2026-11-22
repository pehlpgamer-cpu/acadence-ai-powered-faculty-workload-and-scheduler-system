<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Program;

use App\Http\Concerns\UppercasesInput;
use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplaceProgramRequest extends FormRequest
{
    use UppercasesInput;

    public function authorize(): bool
    {
        $program = $this->route('program');

        return $program instanceof Program
            && ($this->user()?->can('replace', $program) ?? false);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => [...['required'], 'string', 'max:16', 'regex:/^[A-Z0-9]+$/',
                Rule::unique('programs', 'code')->whereNull('deleted_at')->ignore($this->route('program'))],
            'name' => [...['required'], 'string', 'max:128'],
        ];
    }

    protected function uppercaseFields(): array
    {
        return ['code'];
    }
}
