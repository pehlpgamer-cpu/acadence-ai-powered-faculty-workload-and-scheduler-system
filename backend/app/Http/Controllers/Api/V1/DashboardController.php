<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Dashboard\ShowDashboardRequest;
use App\Models\AcademicTerm;
use App\Services\DashboardMetrics;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\JsonResponse;

final class DashboardController
{
    /**
     * Scheduling progress, workload warnings and (for admins) background-job health for a term.
     */
    #[PathParameter('academic_term', type: 'string', format: 'uuid')]
    public function show(ShowDashboardRequest $request, AcademicTerm $academicTerm): JsonResponse
    {
        return response()->json(DashboardMetrics::forTerm($academicTerm, $request->withOperations()));
    }
}
