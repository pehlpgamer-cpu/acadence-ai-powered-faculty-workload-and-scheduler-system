import { useQuery } from '@tanstack/react-query'
import { Abilities } from '#/lib/auth'
import { yearLabel, yearOptions } from '#/lib/courses'
import {
  collegeSectionsQueryOptions,
  type CollegeSection,
  type CollegeSectionFilters,
} from '#/lib/college-sections'
import { programsQueryOptions } from '#/lib/programs'
import { useCan } from '#/hooks/use-auth'
import { DataTable, type Column } from '#/components/common/DataTable'
import { FilterSelect } from '#/components/common/FilterSelect'
import { PagedListCard } from '#/components/common/PagedListCard'
import { RowActions } from '#/components/common/RowActions'
import { SearchInput } from '#/components/common/SearchInput'

type Props = {
  filters: CollegeSectionFilters
  readOnly: boolean
  searchInput: string
  onSearchChange: (search: string) => void
  onProgramChange: (programId: string) => void
  onYearChange: (year: string) => void
  onPageChange: (page: number) => void
  onEdit: (section: CollegeSection) => void
  onDelete: (section: CollegeSection) => void
}

export function CollegeSectionList({
  filters,
  readOnly,
  searchInput,
  onSearchChange,
  onProgramChange,
  onYearChange,
  onPageChange,
  onEdit,
  onDelete,
}: Props) {
  const query = useQuery(collegeSectionsQueryOptions(filters))
  const programs = useQuery(programsQueryOptions())
  const canUpdate = useCan(Abilities.COLLEGE_SECTIONS_UPDATE)
  const canDelete = useCan(Abilities.COLLEGE_SECTIONS_DELETE)
  const canManage = !readOnly && (canUpdate || canDelete)

  const programName = new Map((programs.data ?? []).map((p) => [p.id, p.name]))
  const columns: Column<CollegeSection>[] = [
    { key: 'label', header: 'Section', className: 'font-medium whitespace-nowrap', cell: (s) => s.label },
    { key: 'program', header: 'Program', cell: (s) => programName.get(s.program_id) ?? '—' },
    { key: 'curriculum', header: 'Curriculum', cell: (s) => s.curriculum_version ? 'v' + s.curriculum_version.version + ' - ' + s.curriculum_version.name : 'Unassigned' },
    { key: 'year', header: 'Year', className: 'whitespace-nowrap', cell: (s) => yearLabel(s.college_year) },
    { key: 'students', header: 'Students', cell: (s) => s.student_quantity },
  ]

  return (
    <PagedListCard
      query={query}
      noun="sections"
      onPageChange={onPageChange}
      toolbar={
        <>
          <SearchInput
            aria-label="Search sections"
            placeholder="Search, e.g. BSIT 3-F3…"
            value={searchInput}
            onValueChange={onSearchChange}
          />
          <FilterSelect
            label="Filter by program"
            allLabel="All programs"
            value={filters.programId ?? ''}
            options={(programs.data ?? []).map((p) => ({ value: p.id, label: p.code }))}
            onValueChange={onProgramChange}
          />
          <FilterSelect
            label="Filter by year level"
            allLabel="All years"
            value={filters.years?.[0] ? String(filters.years[0]) : ''}
            options={yearOptions}
            onValueChange={onYearChange}
          />
        </>
      }
    >
      {(sections) => (
        <DataTable
          columns={columns}
          rows={sections}
          rowKey={(s) => s.id}
          emptyMessage="No sections in this term yet."
          renderActions={
            canManage
              ? (s) => (
                  <RowActions
                    name={s.label}
                    editAbility={Abilities.COLLEGE_SECTIONS_UPDATE}
                    deleteAbility={Abilities.COLLEGE_SECTIONS_DELETE}
                    onEdit={() => onEdit(s)}
                    onDelete={() => onDelete(s)}
                  />
                )
              : undefined
          }
        />
      )}
    </PagedListCard>
  )
}
