import { useState } from 'react'
import { FormAlert } from '#/components/common/FormAlert'
import { DownloadButton } from '#/components/exports/DownloadButton'
import { VersionSelect } from '#/components/exports/VersionSelect'
import { Button } from '#/components/ui/button'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '#/components/ui/card'
import { Spinner } from '#/components/ui/spinner'
import { useCompleteExport } from '#/hooks/use-schedule-exports'
import { exportErrorMessage } from '#/lib/schedule-exports'

/**
 * The whole term in one workbook. It can be large, so the server builds it in the background;
 * the card shows progress and offers the file when it is ready.
 */
export function CompleteExportCard({ termId }: { termId: string }) {
  const [version, setVersion] = useState('')
  const { queue, run, download } = useCompleteExport(termId)
  const status = run.data?.status
  const building = queue.isPending || status === 'queued' || status === 'running'
  const error = queue.error ?? run.error ?? download.error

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
        {error && <FormAlert message={exportErrorMessage(error)} />}
        {status === 'failed' && <FormAlert message={run.data?.error ?? 'The workbook could not be built.'} />}
        {building && (
          <p role="status" className="flex items-center gap-2 text-sm text-muted-foreground">
            <Spinner /> Building the workbook… you can keep working; this card updates by itself.
          </p>
        )}
      </CardContent>
      <CardFooter className="flex flex-wrap justify-end gap-2">
        {status === 'completed' && run.data ? (
          <DownloadButton
            label={`Download ${run.data.filename ?? '.xlsx'}`}
            pending={download.isPending}
            onClick={() => download.mutate(run.data)}
          />
        ) : null}
        <Button
          variant={status === 'completed' ? 'outline' : 'default'}
          disabled={building}
          onClick={() => queue.mutate(version ? Number(version) : undefined)}
        >
          {status === 'completed' ? 'Build again' : 'Build workbook'}
        </Button>
      </CardFooter>
    </Card>
  )
}
