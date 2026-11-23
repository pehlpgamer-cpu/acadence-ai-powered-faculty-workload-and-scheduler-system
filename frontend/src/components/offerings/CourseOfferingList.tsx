import { useQuery } from '@tanstack/react-query'
import { Abilities } from '#/lib/auth'
import { yearOptions } from '#/lib/courses'
import { formatMinutes } from '#/lib/duration'
import {
  courseOfferingsQueryOptions,
  offeringLabel,
  type CourseOffering,
  type CourseOfferingFilters,
} from '#/lib/course-offerings'
import { useCan } from '#/hooks/use-auth'
import { DataTable, type Column } from '#/components/common/DataTable'
import { FilterSelect } from '#/components/common/FilterSelect'
import { PagedListCard } from '#/components/common/PagedListCard'
import { RowActions } from '#/components/common/RowActions'
import { SearchInput } from '#/components/common/SearchInput'
import { ContactTimeStatus } from '#/components/offerings/ContactTimeStatus'

const columns: Column<CourseOffering>[] = [
  {
    key: 'course',
    header: 'Course',
    cell: (o) => (
      <div className="min-w-48">
        <div className="font-medium">{o.course.course_code}</div>
        <div className="text-sm text-muted-foreground">{o.course.course_description}</div>
        {o.exception_reason && <div className="mt-1 text-xs text-muted-foreground">Off-cycle: {o.exception_reason}</div>}
      </div>
    ),
  },
  { key: 'section', header: 'Section', className: 'whitespace-nowrap', cell: (o) => o.college_section.label },
  { key: 'required', header: 'Required/wk', cell: (o) => formatMinutes(o.required_minutes) },
  { key: 'scheduled', header: 'Allocated/wk', cell: (o) => formatMinutes(o.scheduled_minutes) },
  {
    key: 'status',
    header: 'Status',
    cell: (o) => <ContactTimeStatus required={o.required_minutes} scheduled={o.scheduled_minutes} />,
  },
]

type Props = {
  filters: CourseOfferingFilters
  readOnly: boolean
  searchInput: string
  onSearchChange: (search: string) => void
  onYearChange: (year: string) => void
  onPageChange: (page: number) => void
  onEdit: (offering: CourseOffering) => void
  onDelete: (offering: CourseOffering) => void
}

export function CourseOfferingList({
  filters,
  readOnly,
  searchInput,
  onSearchChange,
  onYearChange,
  onPageChange,
  onEdit,
  onDelete,
}: Props) {
  const query = useQuery(courseOfferingsQueryOptions(filters))
  const canUpdate = useCan(Abilities.COURSE_OFFERINGS_UPDATE)
  const canDelete = useCan(Abilities.COURSE_OFFERINGS_DELETE)
  const canManage = !readOnly && (canUpdate || canDelete)

  return (
    <PagedListCard
      query={query}
      noun="offerings"
      onPageChange={onPageChange}
      toolbar={
        <>
          <SearchInput
            aria-label="Search offerings"
            placeholder="Search course code or description…"
            value={searchInput}
            onValueChange={onSearchChange}
          />
          <FilterSelect
            label="Filter by year level"
            allLabel="All years"
            value={filters.year ? String(filters.year) : ''}
            options={yearOptions}
            onValueChange={onYearChange}
          />
        </>
      }
    >
      {(offerings) => (
        <DataTable
          columns={columns}
          rows={offerings}
          rowKey={(o) => o.id}
          emptyMessage="No courses offered in this term yet."
          renderActions={
            canManage
              ? (o) => (
                  <RowActions
                    name={offeringLabel(o)}
                    editAbility={Abilities.COURSE_OFFERINGS_UPDATE}
                    deleteAbility={Abilities.COURSE_OFFERINGS_DELETE}
                    onEdit={() => onEdit(o)}
                    onDelete={() => onDelete(o)}
                  />
                )
              : undefined
          }
        />
      )}
    </PagedListCard>
  )
}

