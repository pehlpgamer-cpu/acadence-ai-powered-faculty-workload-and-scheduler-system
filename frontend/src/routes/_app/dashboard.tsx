import { PersonalCapacity } from '#/components/WorkloadCalendar'
import { createFileRoute } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { TermDashboard } from '#/components/dashboard/TermDashboard'
import { MyTimetableCard } from '#/components/exports/MyTimetableCard'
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

  return (
    <div className="space-y-6">
      <PageHeader
        title={user ? `Welcome, ${user.name}` : 'Dashboard'}
        description="Scheduling progress for the term picked in the header."
      />
      <TermScope>
        {(term) => (
          <div key={term.id} className="space-y-6">
            {canSeeMetrics && <TermDashboard termId={term.id} />}
            {!canSeeMetrics && canExportOwn && <><PersonalCapacity termId={term.id}/><MyTimetableCard termId={term.id} /></>}
          </div>
        )}
      </TermScope>
    </div>
  )
}
