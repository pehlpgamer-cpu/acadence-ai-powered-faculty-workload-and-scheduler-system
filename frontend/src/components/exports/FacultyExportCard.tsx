import { useState } from 'react'
import { FormAlert } from '#/components/common/FormAlert'
import { DownloadButton } from '#/components/exports/DownloadButton'
import { FacultyPicker, type FacultySelection } from '#/components/exports/FacultyPicker'
import { VersionSelect } from '#/components/exports/VersionSelect'
import { Button } from '#/components/ui/button'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '#/components/ui/card'
import { useFacultyExport } from '#/hooks/use-schedule-exports'
import { exportErrorMessage } from '#/lib/schedule-exports'

/** Exporters pick a version and any faculty; one timetable sheet each plus a workload summary. */
export function FacultyExportCard({ termId }: { termId: string }) {
  const [version, setVersion] = useState('')
  const [selected, setSelected] = useState<FacultySelection>(new Map())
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
        <VersionSelect termId={termId} value={version} onValueChange={setVersion} />
        <FacultyPicker termId={termId} selected={selected} onChange={setSelected} />
        {exporter.isError && <FormAlert message={exportErrorMessage(exporter.error)} />}
      </CardContent>
      <CardFooter className="flex flex-wrap items-center justify-between gap-3">
        <span className="text-sm text-muted-foreground">
          {selected.size === 0 ? 'No faculty selected' : `${selected.size} selected: ${[...selected.values()].slice(0, 3).join(', ')}${selected.size > 3 ? '…' : ''}`}
        </span>
        <div className="flex gap-2">
          {selected.size > 0 && (
            <Button variant="ghost" onClick={() => setSelected(new Map())}>Clear</Button>
          )}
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
        </div>
      </CardFooter>
    </Card>
  )
}
