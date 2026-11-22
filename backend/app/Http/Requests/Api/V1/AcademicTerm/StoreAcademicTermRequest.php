<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AcademicTerm;

use App\Http\Concerns\ValidatesAcademicTermConsistency;
use App\Models\AcademicTerm;
use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicTermRequest extends FormRequest
{
    use ValidatesAcademicTermConsistency;

    public function authorize(): bool
    {
        return $this->user()?->can('create', AcademicTerm::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->termRules(['required']);
    }
}
