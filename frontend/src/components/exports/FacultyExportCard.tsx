import { useState } from 'react'
import type { Selection } from '#/components/common/CheckboxList'
import { FormAlert } from '#/components/common/FormAlert'
import { DownloadButton } from '#/components/exports/DownloadButton'
import { FacultyPicker } from '#/components/exports/FacultyPicker'
import { SelectionSummary } from '#/components/exports/SelectionSummary'
import { VersionSelect } from '#/components/exports/VersionSelect'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '#/components/ui/card'
import { useFacultyExport } from '#/hooks/use-schedule-exports'
import { exportErrorMessage } from '#/lib/schedule-exports'

/** Exporters pick a version and any faculty; one timetable sheet each plus a workload summary. */
export function FacultyExportCard({ termId }: { termId: string }) {
  const [version, setVersion] = useState('')
  const [selected, setSelected] = useState<Selection<number>>(new Map())
  const exporter = useFacultyExport(termId)

  return (
    <Card>
      <CardHeader>
        <CardTitle>Faculty timetables</CardTitle>
        <CardDescription>
          One sheet per selected faculty member with their classes and scheduled research, plus a
          workload summary. Workload warnings never block the export.
        </CardDescription>
      </CardHeader>
      <CardContent className="space-y-5">
        <VersionSelect id="faculty-version" termId={termId} value={version} onValueChange={setVersion} />
        <FacultyPicker termId={termId} selected={selected} onChange={setSelected} />
        {exporter.isError && <FormAlert message={exportErrorMessage(exporter.error)} />}
      </CardContent>
      <CardFooter className="flex flex-wrap items-center justify-between gap-3">
        <SelectionSummary selected={selected} emptyText="No faculty selected" onClear={() => setSelected(new Map())} />
        <DownloadButton
          label="Download .xlsx"
          pending={exporter.isPending}
          disabled={selected.size === 0}
          onClick={() =>
            exporter.mutate({
              version: version ? Number(version) : undefined,
              facultyIds: [...selected.keys()],
            })
          }
        />
      </CardFooter>
    </Card>
  )
}
