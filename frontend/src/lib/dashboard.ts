import type { Counts, CapacityMember } from '#/components/dashboard/CapacityCharts'
import { queryOptions } from '@tanstack/react-query'
import { api } from '#/lib/api'
import type { ScheduleVersionStatus } from '#/lib/schedule-exports'

/** Mirrors App\Services\DashboardMetrics::forTerm(). */
export type DashboardMetrics = {
  term: { id: string; status: 'active' | 'archived' }
  offerings: { total: number; fully_scheduled: number; required_minutes: number; scheduled_minutes: number }
  sections: number
  schedule_entries: number
  faculty: { total: number; designated: number }
  workload: { counts: Counts; members: CapacityMember[]; teaching_exceeded: number; research_exceeded: number; not_configured: number }
  version: { id: number; version: number; status: ScheduleVersionStatus } | null
  latest_generation: { status: string; created_at: string; error: string | null } | null
  /** Only for users who can read the audit log. */
  operations: { failed_jobs_last_7_days: number; exports_in_progress: number } | null
}

export const dashboardQueryOptions = (termId: string) =>
  queryOptions({
    queryKey: ['dashboard', termId],
    queryFn: async () => (await api.get<DashboardMetrics>(`/academic-terms/${termId}/dashboard`)).data,
    refetchInterval: 60_000,
  })

/** Share of a whole as 0-100, safe for empty terms. */
export const percent = (part: number, whole: number) => (whole === 0 ? 0 : Math.round((part / whole) * 100))
