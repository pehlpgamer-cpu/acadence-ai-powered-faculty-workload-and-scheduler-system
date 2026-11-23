import { PersonalCapacity } from '#/components/WorkloadCalendar'
import { createFileRoute, Link } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { TermDashboard } from '#/components/dashboard/TermDashboard'
import { MyTimetableCard } from '#/components/exports/MyTimetableCard'
import { ArrowUpRight, CalendarBlank } from '@phosphor-icons/react'
import { Button } from '#/components/ui/button'
import { PageHeader } from '#/components/common/PageHeader'
import { useCan, useCurrentUser } from '#/hooks/use-auth'
import { Abilities } from '#/lib/auth'

export const Route = createFileRoute('/_app/dashboard')({
  staticData: { title: 'Dashboard' },
  component: DashboardPage,
})

function DashboardPage() {
  const { data: user } = useCurrentUser()
  const canSeeMetrics = useCan(Abilities.DASHBOARD_SHOW)
  const canExportOwn = useCan(Abilities.SCHEDULE_EXPORTS_OWNER_FACULTY)
  const canGenerate = useCan(Abilities.SCHEDULE_GENERATION_RUN)
  const canViewCalendar = useCan(Abilities.WORKLOAD_SCHEDULES_INDEX)
  const canViewOwnCalendar = useCan(Abilities.WORKLOAD_SCHEDULES_OWNER_INDEX)

  return (
    <div className="space-y-6">
      <PageHeader
        featured
        title={canSeeMetrics ? 'Workload overview' : 'My workload overview'}
        description={
          user
            ? `Signed in as ${user.name}. Activity reflects the selected academic term.`
            : undefined
        }
        actions={
          <div className="flex flex-wrap gap-2">
            {(canViewCalendar || canViewOwnCalendar) && (
              <Button
                variant="outline"
                render={<Link to="/manual-schedule" />}
                size="lg"
              >
                <CalendarBlank /> Workload calendar
              </Button>
            )}
            {canGenerate && (
              <Button render={<Link to="/generate-schedule" />} size="lg">
                Generate workload <ArrowUpRight />
              </Button>
            )}
          </div>
        }
      />
      <TermScope>
        {(term) => (
          <div key={term.id} className="space-y-6">
            {canSeeMetrics && <TermDashboard termId={term.id} />}
            {!canSeeMetrics && canExportOwn && (
              <>
                <PersonalCapacity termId={term.id} />
                <MyTimetableCard termId={term.id} />
              </>
            )}
          </div>
        )}
      </TermScope>
    </div>
  )
}
