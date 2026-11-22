import { useState } from 'react'
import { CheckboxList, type Selection } from '#/components/common/CheckboxList'
import { Pager } from '#/components/common/Pager'
import { QueryContent } from '#/components/common/QueryContent'
import { useTermFaculty } from '#/hooks/use-schedule-exports'

type Props = {
  termId: string
  selected: Selection<number>
  onChange: (next: Selection<number>) => void
}

/** Paged faculty checklist; the selection survives paging. */
export function FacultyPicker({ termId, selected, onChange }: Props) {
  const [page, setPage] = useState(1)
  const faculty = useTermFaculty(termId, page)

  return (
    <QueryContent query={faculty} loadingLabel="Loading faculty">
      {({ data, current_page, last_page, total }) => (
        <div className="space-y-3">
          <CheckboxList
            idPrefix="faculty"
            items={data}
            selected={selected}
            itemKey={(row) => row.id}
            itemLabel={(row) => row.name}
            itemMeta={(row) => row.designation_name ?? 'No designation'}
            empty="No faculty members yet."
            onChange={onChange}
          />
          <Pager
            page={current_page}
            lastPage={last_page}
            total={total}
            noun="faculty"
            disabled={faculty.isFetching}
            onPageChange={setPage}
          />
        </div>
      )}
    </QueryContent>
  )
}
