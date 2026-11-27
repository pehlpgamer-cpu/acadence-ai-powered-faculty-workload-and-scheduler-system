import { DataTable } from '#/components/common/DataTable'
import { confirmAction } from '#/lib/alerts'
import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { QueryContent } from '#/components/common/QueryContent'
import { Badge } from '#/components/ui/badge'
import { Button } from '#/components/ui/button'
import { useCan } from '#/hooks/use-auth'
import { api, errorMessage, httpStatus, validationMessages, type Page } from '#/lib/api'
import { Abilities } from '#/lib/auth'

export const Route = createFileRoute('/_app/schedule-versions')({
  staticData: { title: 'Workload Versions' },
  component: ScheduleVersionsPage,
})

type Version = {
  id: number
  version: number
  status: 'draft' | 'published' | 'archived'
  published_at: string | null
}

type Assessment = { status: string; excess: string }
type FacultyWorkload = {
  faculty_id: number
  faculty_name: string
  designation: { designation_name: string } | null
  policy: { teaching_unit: string; research_unit: string } | null
  teaching_assessment: Assessment | null
  research_assessment: Assessment | null
}

function ScheduleVersionsPage() {
  const canView = useCan(Abilities.SCHEDULE_VERSIONS_INDEX)
  if (!canView) return <FormAlert message="You do not have permission to view workload versions." />

  return (
    <>
      <PageHeader title="Workload Versions" />
      <TermScope>
        {(term, readOnly) => <TermVersions key={term.id} termId={term.id} readOnly={readOnly} />}
      </TermScope>
    </>
  )
}

function TermVersions({ termId, readOnly }: { termId: string; readOnly: boolean }) {
  const canManage = useCan(Abilities.SCHEDULE_VERSIONS_MANAGE)
  const canPublish = useCan(Abilities.SCHEDULE_VERSIONS_PUBLISH)
  const [page, setPage] = useState(1)
  const [selected, setSelected] = useState<number>()
  const client = useQueryClient()
  const url = `/academic-terms/${termId}/schedule-versions`
  const versions = useQuery({
    queryKey: ['schedule-versions', termId, page],
    queryFn: async () => (await api.get<Page<Version>>(url, { params: { page } })).data,
  })
  const details = useQuery({
    queryKey: ['schedule-versions', termId, 'details', selected],
    queryFn: async () => (await api.get<Version & { snapshot: { entries: unknown[]; faculty_workloads: FacultyWorkload[] } | null }>(`${url}/${selected}`)).data,
    enabled: selected !== undefined,
  })
  const action = useMutation({
    mutationFn: (path: string) => api.post(`${url}${path}`),
    onSuccess: async () => {
      setPage(1)
      await client.invalidateQueries({ queryKey: ['schedule-versions', termId] })
    },
  })
  const issues = [...new Set(validationMessages(action.error))]
  const rejected = httpStatus(action.error) === 422
  const publishing = action.variables?.endsWith('/publish')

  return (
    <section className="space-y-4 rounded-lg border p-4">
      {action.error && (
        <FormAlert
          message={rejected ? (publishing ? 'Unable to publish this draft.' : 'Unable to update this workload version.') : errorMessage(action.error)}
          details={issues}
        />
      )}
      <QueryContent query={versions} loadingLabel="Loading workload versions">
        {({ data, last_page }) => (
          <>
            {page === 1 && data[0]?.status !== 'draft' && canManage && !readOnly && (
              <Button disabled={action.isPending} onClick={() => action.mutate('')}>Start draft</Button>
            )}
            <DataTable rows={data} rowKey={(version) => String(version.id)} emptyMessage="No workload versions for this term."
              columns={[
                { key: 'version', header: 'Version', cell: (version) => version.version },
                { key: 'status', header: 'Status', cell: (version) => <Badge variant="secondary" className="capitalize">{version.status}</Badge> },
              ]}
              renderActions={(version) => (
                <div className="flex flex-wrap justify-end gap-2">
                    {version.status === 'draft' && canPublish && !readOnly && details.data?.id === version.id && (
                      <Button disabled={action.isPending} onClick={async () => { if (await confirmAction('Publish workload?', 'Publish', 'Faculty will see this version in My Workload.')) action.mutate(
                         "/" + version.id + "/publish") }}>Publish</Button>
                    )}
                    <Button variant="outline" onClick={() => setSelected(version.id)}>
                      {version.status === 'draft' ? 'Review draft' : 'View snapshot'}
                    </Button>
                    {version.status === 'published' && canManage && !readOnly && (
                      <Button variant="ghost" disabled={action.isPending} onClick={async () => { if (await confirmAction('Archive workload version?', 'Archive')) action.mutate("/" + version.id + "/archive") }}>Archive</Button>
                    )}
                  </div>
              )}
            />
            {last_page > 1 && (
              <div className="flex flex-wrap gap-2">
                <Button variant="outline" disabled={page === 1} onClick={() => setPage(page - 1)}>Previous</Button>
                <Button variant="outline" disabled={page >= last_page} onClick={() => setPage(page + 1)}>Next</Button>
              </div>
            )}
          </>
        )}
      </QueryContent>
      {selected !== undefined && (
        <QueryContent query={details} loadingLabel="Loading workload snapshot">
          {(version) => version.snapshot && (
            <section className="space-y-2 border-t pt-3">
              <h2 className="font-semibold">Version {version.version} snapshot</h2>
              <p>{version.snapshot.entries.length} workload entries</p>
              <DataTable rows={version.snapshot.faculty_workloads} rowKey={(row) => String(row.faculty_id)} emptyMessage="No faculty workload in this version."
                columns={[
                  { key: 'faculty', header: 'Faculty', cell: (row) => row.faculty_name },
                  { key: 'designation', header: 'Designation', cell: (row) => row.designation?.designation_name ?? 'Unassigned' },
                  { key: 'teaching', header: 'Teaching limit', cell: (row) => row.teaching_assessment?.status === 'exceeded'
                    ? 'Exceeded by ' + row.teaching_assessment.excess + ' ' + row.policy?.teaching_unit : row.teaching_assessment?.status === 'at_limit' ? 'At limit' : row.teaching_assessment ? 'Within limit' : 'Not configured' },
                  { key: 'research', header: 'Research limit', cell: (row) => row.research_assessment?.status === 'exceeded'
                    ? 'Exceeded by ' + row.research_assessment.excess + ' ' + row.policy?.research_unit : row.research_assessment?.status === 'at_limit' ? 'At limit' : row.research_assessment ? 'Within limit' : 'Not configured' },
                ]}
              />
            </section>
          )}
        </QueryContent>
      )}
    </section>
  )
}
