import { createFileRoute } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { FacultyExportCard } from '#/components/exports/FacultyExportCard'
import { MyTimetableCard } from '#/components/exports/MyTimetableCard'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { useCan } from '#/hooks/use-auth'
import { Abilities } from '#/lib/auth'

export const Route = createFileRoute('/_app/exports')({
  staticData: { title: 'Timetable Exports' },
  component: ExportsPage,
})

function ExportsPage() {
  const canExportAll = useCan(Abilities.SCHEDULE_EXPORTS_FACULTY)
  const canExportOwn = useCan(Abilities.SCHEDULE_EXPORTS_OWNER_FACULTY)
  if (!canExportAll && !canExportOwn) {
    return <FormAlert message="You do not have permission to export timetables." />
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Timetable Exports"
        description="Download timetables as Excel workbooks for the term picked in the header."
      />
      <TermScope>
        {(term) =>
          canExportAll ? <FacultyExportCard key={term.id} termId={term.id} /> : <MyTimetableCard key={term.id} termId={term.id} />
        }
      </TermScope>
    </div>
  )
}
