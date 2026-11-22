import { useState } from 'react'
import { FormAlert } from '#/components/common/FormAlert'
import { DownloadButton } from '#/components/exports/DownloadButton'
import { VersionSelect } from '#/components/exports/VersionSelect'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '#/components/ui/card'
import { useCompleteExport } from '#/hooks/use-schedule-exports'
import { exportErrorMessage } from '#/lib/schedule-exports'

/** The whole term in one workbook: index, every faculty and section timetable, workload and assignments. */
export function CompleteExportCard({ termId }: { termId: string }) {
  const [version, setVersion] = useState('')
  const exporter = useCompleteExport(termId)

  return (
    <Card>
      <CardHeader>
        <CardTitle>Complete workload schedule</CardTitle>
        <CardDescription>
          An index sheet linking every faculty and section timetable, the faculty workload sheet with
          limits and warnings, and a filterable list of every assignment.
        </CardDescription>
      </CardHeader>
      <CardContent className="space-y-4">
        <VersionSelect id="complete-version" termId={termId} value={version} onValueChange={setVersion} />
        {exporter.isError && <FormAlert message={exportErrorMessage(exporter.error)} />}
      </CardContent>
      <CardFooter className="justify-end">
        <DownloadButton
          label="Download .xlsx"
          pending={exporter.isPending}
          onClick={() => exporter.mutate(version ? Number(version) : undefined)}
        />
      </CardFooter>
    </Card>
  )
}
