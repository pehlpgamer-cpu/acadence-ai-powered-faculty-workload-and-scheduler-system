<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Audit\IndexAuditLogRequest;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class AuditLogController
{
    public const int PER_PAGE = 50;

    /**
     * Newest first. `filter[action]` matches a prefix, e.g. "auth." or "schedule_version.".
     */
    #[QueryParameter('filter[action]', type: 'string', example: 'auth.')]
    #[QueryParameter('filter[actor_id]', type: 'int')]
    #[QueryParameter('filter[academic_term_id]', type: 'string')]
    #[QueryParameter('page', type: 'int')]
    public function index(IndexAuditLogRequest $request): JsonResponse
    {
        $filters = $request->validated('filter', []);

        $page = DB::table('audit_logs as log')
            ->leftJoin('users as actor', 'actor.id', '=', 'log.actor_id')
            ->when(isset($filters['action']), fn ($query) => $query->whereLike('log.action', addcslashes($filters['action'], '%_\\').'%'))
            ->when(isset($filters['actor_id']), fn ($query) => $query->where('log.actor_id', $filters['actor_id']))
            ->when(isset($filters['academic_term_id']), fn ($query) => $query->where('log.academic_term_id', $filters['academic_term_id']))
            ->orderByDesc('log.id')
            ->paginate(self::PER_PAGE, [
                'log.id', 'log.action', 'log.actor_id', 'actor.name as actor_name', 'log.subject_type', 'log.subject_id',
                'log.academic_term_id', 'log.old_values', 'log.new_values', 'log.context', 'log.ip_address', 'log.created_at',
            ])
            ->through(function (object $row): object {
                foreach (['old_values', 'new_values', 'context'] as $column) {
                    $row->{$column} = $row->{$column} === null ? null : json_decode($row->{$column}, true, flags: JSON_THROW_ON_ERROR);
                }

                return $row;
            })
            ->appends($request->query());

        return response()->json($page);
    }
}
