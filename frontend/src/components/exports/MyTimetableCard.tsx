import { FormAlert } from '#/components/common/FormAlert'
import { DownloadButton } from '#/components/exports/DownloadButton'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '#/components/ui/card'
import { useFacultyExport } from '#/hooks/use-schedule-exports'
import { exportErrorMessage } from '#/lib/schedule-exports'

/** Self-service: the signed-in faculty member's timetable from the latest published version. */
export function MyTimetableCard({ termId }: { termId: string }) {
  const exporter = useFacultyExport(termId)

  return (
    <Card>
      <CardHeader>
        <CardTitle>My timetable</CardTitle>
        <CardDescription>
          Your classes, scheduled research and workload summary from the latest published schedule.
        </CardDescription>
      </CardHeader>
      <CardContent className="space-y-4">
        {exporter.isError && <FormAlert message={exportErrorMessage(exporter.error)} />}
        <DownloadButton label="Download my timetable" pending={exporter.isPending} onClick={() => exporter.mutate({})} />
      </CardContent>
    </Card>
  )
}
