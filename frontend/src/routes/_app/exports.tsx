import { createFileRoute } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { CompleteExportCard } from '#/components/exports/CompleteExportCard'
import { FacultyExportCard } from '#/components/exports/FacultyExportCard'
import { MyTimetableCard } from '#/components/exports/MyTimetableCard'
import { SectionExportCard } from '#/components/exports/SectionExportCard'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { useCan } from '#/hooks/use-auth'
import { Abilities } from '#/lib/auth'

export const Route = createFileRoute('/_app/exports')({
  staticData: { title: 'Timetable Exports' },
  component: ExportsPage,
})

function ExportsPage() {
  const canExportComplete = useCan(Abilities.SCHEDULE_EXPORTS_COMPLETE)
  const canExportFaculty = useCan(Abilities.SCHEDULE_EXPORTS_FACULTY)
  const canExportOwn = useCan(Abilities.SCHEDULE_EXPORTS_OWNER_FACULTY)
  const canExportSections = useCan(Abilities.SCHEDULE_EXPORTS_SECTIONS)
  if (!canExportComplete && !canExportFaculty && !canExportOwn && !canExportSections) {
    return <FormAlert message="You do not have permission to export timetables." />
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Timetable Exports"
        description="Download timetables as Excel workbooks for the term picked in the header."
      />
      <TermScope>
        {(term) => (
          <div key={term.id} className="space-y-6">
            {canExportComplete && <CompleteExportCard termId={term.id} />}
            <div className="grid gap-6 xl:grid-cols-2">
              {canExportFaculty ? <FacultyExportCard termId={term.id} /> : canExportOwn && <MyTimetableCard termId={term.id} />}
              {canExportSections && <SectionExportCard termId={term.id} />}
            </div>
          </div>
        )}
      </TermScope>
    </div>
  )
}
