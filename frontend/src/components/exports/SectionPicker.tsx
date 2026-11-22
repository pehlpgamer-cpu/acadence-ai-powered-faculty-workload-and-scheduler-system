import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { CheckboxList, type Selection } from '#/components/common/CheckboxList'
import { Pager } from '#/components/common/Pager'
import { QueryContent } from '#/components/common/QueryContent'
import { collegeSectionsQueryOptions, type CollegeYear } from '#/lib/college-sections'

type Props = {
  termId: string
  programId: string
  year: string
  selected: Selection<string>
  onChange: (next: Selection<string>) => void
}

/** Sections of the term narrowed by the program/year filters; picks survive paging and filtering. */
export function SectionPicker({ termId, programId, year, selected, onChange }: Props) {
  const [page, setPage] = useState(1)
  const sections = useQuery(
    collegeSectionsQueryOptions({
      termId,
      page,
      programId: programId || undefined,
      years: year ? [Number(year) as CollegeYear] : undefined,
    }),
  )

  return (
    <QueryContent query={sections} loadingLabel="Loading sections">
      {({ data, current_page, last_page, total }) => (
        <div className="space-y-3">
          <CheckboxList
            idPrefix="section"
            items={data}
            selected={selected}
            itemKey={(section) => section.id}
            itemLabel={(section) => section.label}
            itemMeta={(section) => `${section.student_quantity} students`}
            empty="No sections match these filters."
            onChange={onChange}
          />
          <Pager
            page={current_page}
            lastPage={last_page}
            total={total}
            noun="sections"
            disabled={sections.isFetching}
            onPageChange={setPage}
          />
        </div>
      )}
    </QueryContent>
  )
}
