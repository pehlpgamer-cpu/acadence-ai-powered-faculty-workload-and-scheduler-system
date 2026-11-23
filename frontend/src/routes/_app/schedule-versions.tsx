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
import { api, errorMessage, type Page } from '#/lib/api'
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

  return (
    <section className="space-y-4 rounded-lg border p-4">
      {action.error && <FormAlert message={errorMessage(action.error)} />}
      <QueryContent query={versions} loadingLabel="Loading workload versions">
        {({ data, last_page }) => (
          <>
            {!data.length && <p>No workload versions for this term.</p>}
            {page === 1 && data[0]?.status !== 'draft' && canManage && !readOnly && (
              <Button disabled={action.isPending} onClick={() => action.mutate('')}>Start draft</Button>
            )}
            <ul className="divide-y">
              {data.map((version) => (
                <li key={version.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                  <span className="flex items-center gap-2">
                    Version {version.version}<Badge variant="secondary" className="capitalize">{version.status}</Badge>
                  </span>
                  <div className="flex flex-wrap gap-2">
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
                </li>
              ))}
            </ul>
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
              <ul className="divide-y">
                {version.snapshot.faculty_workloads.map((workload) => (
                  <li key={workload.faculty_id} className="py-2">
                    <p>{workload.faculty_name} · {workload.designation?.designation_name ?? 'Unassigned'}</p>
                    {!workload.policy && <p>Workload policy not configured.</p>}
                    {workload.teaching_assessment?.status === 'exceeded' && (
                      <p>Teaching limit exceeded by {workload.teaching_assessment.excess} {workload.policy?.teaching_unit}.</p>
                    )}
                    {workload.research_assessment?.status === 'exceeded' && (
                      <p>Research limit exceeded by {workload.research_assessment.excess} {workload.policy?.research_unit}.</p>
                    )}
                  </li>
                ))}
              </ul>
            </section>
          )}
        </QueryContent>
      )}
    </section>
  )
}
