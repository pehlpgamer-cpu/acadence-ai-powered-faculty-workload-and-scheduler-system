<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AcademicTerm;

use App\Models\AcademicTerm;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ArchiveAcademicTermRequest extends FormRequest
{
    public function authorize(): Response|bool
    {
        $academicTerm = $this->route('academic_term');

        return $academicTerm instanceof AcademicTerm
            && $this->user() !== null
            ? Gate::inspect('archive', $academicTerm)
            : false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
