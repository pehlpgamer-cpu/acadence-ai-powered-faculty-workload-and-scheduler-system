import { createFileRoute } from '@tanstack/react-router'
import { Plus } from '@phosphor-icons/react'
import { z } from 'zod'
import { Abilities } from '#/lib/auth'
import { collegeYears, type CollegeSection, type CollegeYear } from '#/lib/college-sections'
import { useDeleteCollegeSection } from '#/hooks/use-college-sections'
import { useCrudDialogs } from '#/hooks/use-crud-dialogs'
import { useSearchInput } from '#/hooks/use-search-input'
import { TermScope } from '#/components/academic-terms/TermScope'
import { Can } from '#/components/common/Can'
import { DeleteDialog } from '#/components/common/DeleteDialog'
import { PageHeader } from '#/components/common/PageHeader'
import { CollegeSectionFormDialog } from '#/components/sections/CollegeSectionFormDialog'
import { CollegeSectionList } from '#/components/sections/CollegeSectionList'
import { Button } from '#/components/ui/button'

const searchSchema = z.object({
  page: z.coerce.number().int().min(1).default(1).catch(1),
  q: z.string().default('').catch(''),
  program: z.string().default('').catch(''),
  year: z.coerce.number().pipe(z.literal(collegeYears)).optional().catch(undefined),
})

export const Route = createFileRoute('/_app/sections')({
  staticData: { title: 'Sections' },
  validateSearch: searchSchema,
  component: SectionsPage,
})

function SectionsPage() {
  const { page, q, program, year } = Route.useSearch()
  const navigate = Route.useNavigate()
  const dialogs = useCrudDialogs<CollegeSection>()
  const remove = useDeleteCollegeSection()
  const [searchInput, setSearchInput] = useSearchInput(q, (next) =>
    void navigate({ search: (s) => ({ ...s, page: 1, q: next }), replace: true }),
  )
  const goToPage = (next: number) => void navigate({ search: (s) => ({ ...s, page: next }) })
  const setProgram = (next: string) => void navigate({ search: (s) => ({ ...s, page: 1, program: next }) })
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
            title="Sections"
            description="Program, year level and section of each class group in this term."
            actions={
              <Can ability={Abilities.COLLEGE_SECTIONS_CREATE}>
                <Button disabled={readOnly} onClick={() => dialogs.openForm(null)}>
                  <Plus /> Add section
                </Button>
              </Can>
            }
          />
          <CollegeSectionList
            filters={{
              termId: term.id,
              page,
              search: q,
              programId: program || undefined,
              years: year ? [year] : undefined,
            }}
            readOnly={readOnly}
            searchInput={searchInput}
            onSearchChange={setSearchInput}
            onProgramChange={setProgram}
            onYearChange={setYear}
            onPageChange={goToPage}
            onEdit={dialogs.openForm}
            onDelete={dialogs.setDeleting}
          />
          <CollegeSectionFormDialog
            open={dialogs.formOpen}
            termId={term.id}
            section={dialogs.editing}
            onOpenChange={dialogs.setFormOpen}
          />
          <DeleteDialog
            item={dialogs.deleting}
            noun="section"
            describe={(s) => s.label}
            mutation={remove}
            onClose={dialogs.closeDelete}
          />
        </>
      )}
    </TermScope>
  )
}
