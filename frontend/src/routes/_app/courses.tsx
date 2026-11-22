import { createFileRoute } from '@tanstack/react-router'
import { Plus } from '@phosphor-icons/react'
import { z } from 'zod'
import { Abilities } from '#/lib/auth'
import { courseLabel, coursesQueryOptions, type Course } from '#/lib/courses'
import { useDeleteCourse } from '#/hooks/use-courses'
import { useCrudDialogs } from '#/hooks/use-crud-dialogs'
import { useSearchInput } from '#/hooks/use-search-input'
import { Can } from '#/components/common/Can'
import { DeleteDialog } from '#/components/common/DeleteDialog'
import { PageHeader } from '#/components/common/PageHeader'
import { CourseFormDialog } from '#/components/courses/CourseFormDialog'
import { CourseList } from '#/components/courses/CourseList'
import { Button } from '#/components/ui/button'

const searchSchema = z.object({
  page: z.coerce.number().int().min(1).default(1).catch(1),
  q: z.string().default('').catch(''),
})

export const Route = createFileRoute('/_app/courses')({
  staticData: { title: 'Courses' },
  validateSearch: searchSchema,
  loaderDeps: ({ search }) => ({ page: search.page, q: search.q }),
  // Prefetch only; errors (e.g. 403) are shown by the list, not the router.
  loader: ({ context, deps }) =>
    void context.queryClient
      .prefetchQuery(coursesQueryOptions({ page: deps.page, search: deps.q }))
      .catch(() => undefined),
  component: CoursesPage,
})

function CoursesPage() {
  const { page, q } = Route.useSearch()
  const navigate = Route.useNavigate()
  const dialogs = useCrudDialogs<Course>()
  const remove = useDeleteCourse()
  const [searchInput, setSearchInput] = useSearchInput(q, (next) =>
    void navigate({ search: (s) => ({ ...s, page: 1, q: next }), replace: true }),
  )
  const goToPage = (next: number) => void navigate({ search: (s) => ({ ...s, page: next }) })

  return (
    <>
      <PageHeader
        eyebrow="Academics"
        title="Courses"
        description="The course catalog. Offer a course to sections on the Offerings page."
        actions={
          <Can ability={Abilities.COURSES_CREATE}>
            <Button onClick={() => dialogs.openForm(null)}>
              <Plus /> Add course
            </Button>
          </Can>
        }
      />
      <CourseList
        filters={{ page, search: q }}
        searchInput={searchInput}
        onSearchChange={setSearchInput}
        onPageChange={goToPage}
        onEdit={dialogs.openForm}
        onDelete={dialogs.setDeleting}
      />
      <CourseFormDialog open={dialogs.formOpen} course={dialogs.editing} onOpenChange={dialogs.setFormOpen} />
      <DeleteDialog
        item={dialogs.deleting}
        noun="course"
        describe={courseLabel}
        mutation={remove}
        onClose={dialogs.closeDelete}
      />
    </>
  )
}
