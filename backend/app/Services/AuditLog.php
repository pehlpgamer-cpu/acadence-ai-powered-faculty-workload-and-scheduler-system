<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicTerm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Append-only audit trail for security-relevant actions: sign-ins, workload-policy
 * changes, schedule edits, generation, publication and exports. Secrets never reach it:
 * any key that looks like a password, token, secret or API key is redacted, at any depth.
 */
final class AuditLog
{
    public const string REDACTED = '[redacted]';

    private const string SECRET_KEYS = '/password|passwd|token|secret|api[_-]?key|authorization|remember/i';

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @param  array<string, mixed>  $context
     */
    public static function record(
        string $action,
        ?string $subjectType = null,
        string|int|null $subjectId = null,
        array $old = [],
        array $new = [],
        array $context = [],
        ?string $termId = null,
        ?int $actorId = null,
    ): void {
        $request = app()->runningInConsole() ? null : request();

        DB::table('audit_logs')->insert([
            'actor_id' => $actorId ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId === null ? null : (string) $subjectId,
            'academic_term_id' => $termId,
            'old_values' => self::json($old),
            'new_values' => self::json($new),
            'context' => self::json($context + array_filter([
                'user_agent' => $request === null ? null : mb_substr((string) $request->userAgent(), 0, 255),
            ])),
            'ip_address' => $request?->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Who exported which version of which term, and what scope.
     *
     * @param  array<string, mixed>  $scope
     */
    public static function export(string $action, AcademicTerm $term, object $version, array $scope = []): void
    {
        self::record($action, 'schedule_version', $version->id, context: [
            'version' => $version->version,
            'status' => $version->status,
            ...$scope,
        ], termId: $term->id);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SECRET_KEYS, $key) === 1) {
                $values[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $values[$key] = self::redact($value);
            }
        }

        return $values;
    }

    /** @param  array<array-key, mixed>  $values */
    private static function json(array $values): ?string
    {
        return $values === [] ? null : json_encode(self::redact($values), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
