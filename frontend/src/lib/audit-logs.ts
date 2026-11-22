import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { api, type Page } from '#/lib/api'

/** Row from AuditLogController@index. Secrets are already redacted server-side. */
export type AuditLogEntry = {
  id: number
  action: string
  actor_id: number | null
  actor_name: string | null
  subject_type: string | null
  subject_id: string | null
  academic_term_id: string | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  context: Record<string, unknown> | null
  ip_address: string | null
  created_at: string
}

/** Action prefixes the API filters on (filter[action] matches a prefix). */
export const auditActionOptions = [
  { value: 'auth.', label: 'Sign-in and accounts' },
  { value: 'workload_policy.', label: 'Workload policies' },
  { value: 'workload_schedule.', label: 'Schedule edits' },
  { value: 'schedule_generation.', label: 'Generation' },
  { value: 'schedule_version.', label: 'Drafts and publication' },
  { value: 'export.', label: 'Exports' },
]

export type AuditLogFilters = { page: number; action?: string; termId?: string }

export const auditLogKeys = {
  all: ['audit-logs'] as const,
  list: (f: AuditLogFilters) => [...auditLogKeys.all, 'list', f] as const,
}

export const auditLogsQueryOptions = (filters: AuditLogFilters) =>
  queryOptions({
    queryKey: auditLogKeys.list(filters),
    queryFn: async ({ signal }) =>
      (
        await api.get<Page<AuditLogEntry>>('/audit-logs', {
          signal,
          params: {
            page: filters.page,
            'filter[action]': filters.action || undefined,
            'filter[academic_term_id]': filters.termId || undefined,
          },
        })
      ).data,
    placeholderData: keepPreviousData,
  })

/** "workload_policy.updated" → "Workload policy updated". */
export const actionLabel = (action: string) => {
  const text = action.replaceAll(/[._]/g, ' ')
  return text.charAt(0).toUpperCase() + text.slice(1)
}

/** Short "field: old → new" lines for the changes an entry recorded. */
export function changeLines(entry: AuditLogEntry): string[] {
  const keys = new Set([...Object.keys(entry.old_values ?? {}), ...Object.keys(entry.new_values ?? {})])
  const show = (value: unknown) => (value === null || value === undefined ? '—' : String(value))
  return [...keys].map((key) =>
    entry.old_values && entry.new_values
      ? `${key}: ${show(entry.old_values[key])} → ${show(entry.new_values[key])}`
      : `${key}: ${show((entry.new_values ?? entry.old_values ?? {})[key])}`,
  )
}
