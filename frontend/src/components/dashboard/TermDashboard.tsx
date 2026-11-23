import { CapacityCharts } from './CapacityCharts'
import { TermCharts } from './TermCharts'
import {
  CalendarCheck,
  ChalkboardTeacher,
  ClockCountdown,
  Robot,
  UsersThree,
  Warning,
  WarningOctagon,
} from '@phosphor-icons/react'
import { useQuery } from '@tanstack/react-query'
import { QueryContent } from '#/components/common/QueryContent'
import { StatCard } from '#/components/dashboard/StatCard'
import { Badge } from '#/components/ui/badge'
import { dashboardQueryOptions, percent } from '#/lib/dashboard'
import { formatMinutes } from '#/lib/duration'

/** Scheduling progress for the term picked in the header. */
export function TermDashboard({ termId }: { termId: string }) {
  const metrics = useQuery(dashboardQueryOptions(termId))

  return (
    <QueryContent query={metrics} loadingLabel="Loading dashboard">
      {(m) => {
        const overloaded =
          m.workload.teaching_exceeded + m.workload.research_exceeded
        return (
          <div className="space-y-5">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
              <StatCard
                title="Offerings meeting contact time"
                color="blue"
                icon={CalendarCheck}
                value={`${m.offerings.fully_scheduled} / ${m.offerings.total}`}
                progress={percent(
                  m.offerings.fully_scheduled,
                  m.offerings.total,
                )}
                detail={`${formatMinutes(m.offerings.scheduled_minutes)} of ${formatMinutes(m.offerings.required_minutes)} weekly contact time placed`}
              />
              <StatCard
                title="Faculty with a designation"
                color="green"
                icon={UsersThree}
                value={`${m.faculty.designated} / ${m.faculty.total}`}
                progress={percent(m.faculty.designated, m.faculty.total)}
                detail={
                  m.workload.not_configured > 0
                    ? `${m.workload.not_configured} without a configured workload policy`
                    : 'Every faculty member with workload has a policy'
                }
              />
              <StatCard
                title="Workload above limits"
                color={overloaded > 0 ? 'amber' : 'green'}
                icon={overloaded > 0 ? Warning : ChalkboardTeacher}
                tone={overloaded > 0 ? 'warning' : 'default'}
                value={overloaded}
                detail={
                  overloaded > 0
                    ? `${m.workload.teaching_exceeded} teaching, ${m.workload.research_exceeded} research. Resolve before publishing.`
                    : 'No faculty workload above configured limits'
                }
              />
              <StatCard
                title="Workload version"
                color="lilac"
                icon={ClockCountdown}
                value={
                  m.version ? (
                    <span className="flex items-center gap-2">
                      v{m.version.version}
                      <Badge variant="secondary" className="capitalize">
                        {m.version.status}
                      </Badge>
                    </span>
                  ) : (
                    'No version'
                  )
                }
                detail={`${m.schedule_entries} entries across ${m.sections} sections`}
              />
            </div>
            <TermCharts offerings={m.offerings} />
            <CapacityCharts
              members={m.workload.members}
              counts={m.workload.counts}
            />
            <div className="grid gap-4 sm:grid-cols-2">
              <StatCard
                title="Latest generation"
                icon={Robot}
                value={
                  <span className="capitalize">
                    {m.latest_generation?.status ?? 'Not run'}
                  </span>
                }
                detail={
                  m.latest_generation?.error ??
                  (m.latest_generation
                    ? new Date(m.latest_generation.created_at).toLocaleString()
                    : 'Generate a draft from the Generate Workload page.')
                }
                tone={
                  m.latest_generation?.status === 'failed'
                    ? 'warning'
                    : 'default'
                }
              />
              {m.operations && (
                <StatCard
                  title="Background jobs"
                  icon={WarningOctagon}
                  tone={
                    m.operations.failed_jobs_last_7_days > 0
                      ? 'warning'
                      : 'default'
                  }
                  value={m.operations.failed_jobs_last_7_days}
                  detail={`failed in the last 7 days · ${m.operations.exports_in_progress} exports building`}
                />
              )}
            </div>
          </div>
        )
      }}
    </QueryContent>
  )
}
