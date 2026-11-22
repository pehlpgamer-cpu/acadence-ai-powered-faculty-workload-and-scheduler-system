import { useState } from 'react'
import { Pager } from '#/components/common/Pager'
import { QueryContent } from '#/components/common/QueryContent'
import { Checkbox } from '#/components/ui/checkbox'
import { Label } from '#/components/ui/label'
import { useTermFaculty } from '#/hooks/use-schedule-exports'
import type { TermFaculty } from '#/lib/schedule-exports'

export type FacultySelection = ReadonlyMap<number, string>

type Props = {
  termId: string
  selected: FacultySelection
  onChange: (next: FacultySelection) => void
}

/** Paged faculty checklist; the selection survives paging. */
export function FacultyPicker({ termId, selected, onChange }: Props) {
  const [page, setPage] = useState(1)
  const faculty = useTermFaculty(termId, page)

  const toggle = (rows: TermFaculty[], checked: boolean) => {
    const next = new Map(selected)
    for (const row of rows) {
      if (checked) next.set(row.id, row.name)
      else next.delete(row.id)
    }
    onChange(next)
  }

  return (
    <QueryContent query={faculty} loadingLabel="Loading faculty">
      {({ data, current_page, last_page, total }) => {
        const allOnPage = data.length > 0 && data.every((row) => selected.has(row.id))
        return (
          <div className="space-y-3">
            {data.length === 0 ? (
              <p className="text-sm text-muted-foreground">No faculty members yet.</p>
            ) : (
              <ul className="divide-y rounded-md border">
                <li className="flex items-center gap-3 bg-muted/50 px-3 py-2">
                  <Checkbox
                    id="faculty-page"
                    checked={allOnPage}
                    onCheckedChange={(checked) => toggle(data, checked)}
                  />
                  <Label htmlFor="faculty-page">Select everyone on this page</Label>
                </li>
                {data.map((row) => (
                  <li key={row.id} className="flex items-center gap-3 px-3 py-2">
                    <Checkbox
                      id={`faculty-${row.id}`}
                      checked={selected.has(row.id)}
                      onCheckedChange={(checked) => toggle([row], checked)}
                    />
                    <Label htmlFor={`faculty-${row.id}`} className="flex flex-1 flex-wrap justify-between gap-2 font-normal">
                      <span>{row.name}</span>
                      <span className="text-muted-foreground">{row.designation_name ?? 'No designation'}</span>
                    </Label>
                  </li>
                ))}
              </ul>
            )}
            <Pager
              page={current_page}
              lastPage={last_page}
              total={total}
              noun="faculty"
              disabled={faculty.isFetching}
              onPageChange={setPage}
            />
          </div>
        )
      }}
    </QueryContent>
  )
}
