import { useQuery } from '@tanstack/react-query'
import { Abilities } from '#/lib/auth'
import { formatMinutes } from '#/lib/duration'
import { coursesQueryOptions, type Course, type CourseFilters } from '#/lib/courses'
import { useCan } from '#/hooks/use-auth'
import { DataTable, type Column } from '#/components/common/DataTable'
import { PagedListCard } from '#/components/common/PagedListCard'
import { RowActions } from '#/components/common/RowActions'
import { SearchInput } from '#/components/common/SearchInput'

const columns: Column<Course>[] = [
  { key: 'code', header: 'Code', className: 'font-medium whitespace-nowrap', cell: (c) => c.course_code },
  { key: 'description', header: 'Description', cell: (c) => c.course_description },
  { key: 'units', header: 'Units', cell: (c) => c.units },
  { key: 'lecture', header: 'Lecture/wk', cell: (c) => formatMinutes(c.lecture_minutes) },
  { key: 'laboratory', header: 'Lab/wk', cell: (c) => formatMinutes(c.laboratory_minutes) },
]

type Props = {
  filters: CourseFilters
  searchInput: string
  onSearchChange: (search: string) => void
  onPageChange: (page: number) => void
  onEdit: (course: Course) => void
  onDelete: (course: Course) => void
}

export function CourseList({ filters, searchInput, onSearchChange, onPageChange, onEdit, onDelete }: Props) {
  const query = useQuery(coursesQueryOptions(filters))
  const canUpdate = useCan(Abilities.COURSES_UPDATE)
  const canDelete = useCan(Abilities.COURSES_DELETE)
  const canManage = canUpdate || canDelete

  return (
    <PagedListCard
      query={query}
      noun="courses"
      onPageChange={onPageChange}
      toolbar={
        <SearchInput
          aria-label="Search courses"
          placeholder="Search code or description…"
          value={searchInput}
          onValueChange={onSearchChange}
        />
      }
    >
      {(courses) => (
        <DataTable
          columns={columns}
          rows={courses}
          rowKey={(c) => c.id}
          emptyMessage="No courses found."
          renderActions={
            canManage
              ? (c) => (
                  <RowActions
                    name={c.course_code}
                    editAbility={Abilities.COURSES_UPDATE}
                    deleteAbility={Abilities.COURSES_DELETE}
                    onEdit={() => onEdit(c)}
                    onDelete={() => onDelete(c)}
                  />
                )
              : undefined
          }
        />
      )}
    </PagedListCard>
  )
}
