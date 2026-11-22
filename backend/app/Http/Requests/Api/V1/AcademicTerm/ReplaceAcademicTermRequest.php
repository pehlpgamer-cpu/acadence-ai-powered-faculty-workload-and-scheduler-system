<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AcademicTerm;

use App\Http\Concerns\ValidatesAcademicTermConsistency;
use App\Models\AcademicTerm;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * PUT: full replacement, so every field is required.
 */
class ReplaceAcademicTermRequest extends FormRequest
{
    use ValidatesAcademicTermConsistency;

    /**
     * Returns the policy response so the "archived terms are read-only" reason reaches the client.
     */
    public function authorize(): Response|bool
    {
        $academicTerm = $this->route('academic_term');

        return $academicTerm instanceof AcademicTerm
            && $this->user() !== null
            ? Gate::inspect('replace', $academicTerm)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return $this->termRules(['required']);
    }
}
