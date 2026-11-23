import { useState } from 'react'
import { BulkOfferingDialog } from '#/components/offerings/BulkOfferingDialog'
import { confirmAction } from '#/lib/alerts'
import { createFileRoute } from '@tanstack/react-router'
import { Plus } from '@phosphor-icons/react'
import { z } from 'zod'
import { Abilities } from '#/lib/auth'
import { collegeYears, type CollegeYear } from '#/lib/courses'
import { offeringLabel, type CourseOffering } from '#/lib/course-offerings'
import { useDeleteCourseOffering } from '#/hooks/use-course-offerings'
import { useCrudDialogs } from '#/hooks/use-crud-dialogs'
import { useSearchInput } from '#/hooks/use-search-input'
import { TermScope } from '#/components/academic-terms/TermScope'
import { Can } from '#/components/common/Can'
import { PageHeader } from '#/components/common/PageHeader'
import { CourseOfferingFormDialog } from '#/components/offerings/CourseOfferingFormDialog'
import { CourseOfferingList } from '#/components/offerings/CourseOfferingList'
import { Button } from '#/components/ui/button'

const searchSchema = z.object({
  page: z.coerce.number().int().min(1).default(1).catch(1),
  q: z.string().default('').catch(''),
  year: z.coerce.number().pipe(z.literal(collegeYears)).optional().catch(undefined),
})

export const Route = createFileRoute('/_app/offerings')({
  staticData: { title: 'Offerings' },
  validateSearch: searchSchema,
  component: OfferingsPage,
})

function OfferingsPage() {
  const { page, q, year } = Route.useSearch()
  const navigate = Route.useNavigate()
  const dialogs = useCrudDialogs<CourseOffering>()
  const [bulkOpen, setBulkOpen] = useState(false)
  const remove = useDeleteCourseOffering()
  const [searchInput, setSearchInput] = useSearchInput(q, (next) =>
    void navigate({ search: (s) => ({ ...s, page: 1, q: next }), replace: true }),
  )
  const goToPage = (next: number) => void navigate({ search: (s) => ({ ...s, page: next }) })
  const setYear = (next: string) =>
    void navigate({
      search: (s) => ({ ...s, page: 1, year: next ? (Number(next) as CollegeYear) : undefined }),
    })

  return (
    <TermScope>
      {(term, readOnly) => (
        <>
          <PageHeader
            eyebrow="Academics"
            title="Offerings"
            description="Courses taught to each section this term. Each section's hours are counted separately."
            actions={
              <Can ability={Abilities.COURSE_OFFERINGS_CREATE}>
                <div className="flex flex-wrap gap-2">
                  <Button disabled={readOnly} onClick={() => setBulkOpen(true)}>
                    <Plus /> Add curriculum offerings
                  </Button>
                  <Button variant="outline" disabled={readOnly} onClick={() => dialogs.openForm(null)}>
                    Add individual offering
                  </Button>
                </div>
              </Can>
            }
          />
          <CourseOfferingList
            filters={{ termId: term.id, page, search: q, year }}
            readOnly={readOnly}
            searchInput={searchInput}
            onSearchChange={setSearchInput}
            onYearChange={setYear}
            onPageChange={goToPage}
            onEdit={dialogs.openForm}
            onDelete={async (item) => { if (!remove.isPending && await confirmAction('Delete course offering?', 'Delete', offeringLabel(item))) remove.mutate(item.id) }}
          />
          <BulkOfferingDialog termId={term.id} open={bulkOpen} onOpenChange={setBulkOpen} />
          <CourseOfferingFormDialog
            open={dialogs.formOpen}
            termId={term.id}
            offering={dialogs.editing}
            onOpenChange={dialogs.setFormOpen}
          />
        </>
      )}
    </TermScope>
  )
}
