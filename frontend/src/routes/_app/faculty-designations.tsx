import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { ResearchActivities, type ResearchAssessment, type ResearchSummary } from '#/components/academic-terms/ResearchActivities'
import { WorkloadPolicyEditor, type WorkloadPolicyLimits } from '#/components/academic-terms/WorkloadPolicyEditor'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { QueryContent } from '#/components/common/QueryContent'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { useCan, useCurrentUser } from '#/hooks/use-auth'
import { api, errorMessage } from '#/lib/api'
import { Abilities } from '#/lib/auth'

export const Route = createFileRoute('/_app/faculty-designations')({
  staticData: { title: 'Faculty Designations' },
  component: FacultyDesignationsPage,
})

type Designation = { id: string; name: string }
type Faculty = { id: number; name: string; designation_name: string | null }
type FacultyPage = { data: Faculty[]; last_page: number }
type Profile = {
  name: string
  designation: { designation_name: string } | null
  scheduled_sessions: number | null
  workload_policy_status: string
  workload_policy: WorkloadPolicyLimits | null
  research: ResearchSummary | null
  research_assessment: ResearchAssessment | null
  teaching_assessment: (ResearchAssessment & { actual: string }) | null
}

const catalogUrl = '/faculty-designations'
const queryRoot = ['faculty-designations'] as const

function FacultyDesignationsPage() {
  const { data: user } = useCurrentUser()
  const canList = useCan(Abilities.FACULTY_DESIGNATIONS_INDEX)
  const canManage = useCan(Abilities.FACULTY_DESIGNATIONS_MANAGE)
  const canAssign = useCan(Abilities.FACULTY_DESIGNATIONS_ASSIGN)
  const canManagePolicy = useCan(Abilities.WORKLOAD_POLICIES_MANAGE)
  const catalog = useQuery({
    queryKey: [...queryRoot, 'catalog'],
    queryFn: async () => (await api.get<Designation[]>(catalogUrl)).data,
    enabled: canList || canAssign || canManage || canManagePolicy,
  })

  return (
    <>
      <PageHeader title="Faculty Designations" />
      {(canList || canManage) && (
        <QueryContent query={catalog} loadingLabel="Loading designations">
          {(designations) => <Catalog designations={designations} canManage={canManage} />}
        </QueryContent>
      )}
      {user && (
        <TermScope>
          {(term, readOnly) => (
            <>
              {canManagePolicy && (
                <QueryContent query={catalog} loadingLabel="Loading policy designations">
                  {(designations) => <WorkloadPolicyEditor key={term.id} termId={term.id} designations={designations} readOnly={readOnly} />}
                </QueryContent>
              )}
              <FacultyTerm key={term.id} termId={term.id} userId={user.id}
                canAssign={canAssign} readOnly={readOnly} designations={catalog.data ?? []} />
            </>
          )}
        </TermScope>
      )}
    </>
  )
}

function Catalog({ designations, canManage }: { designations: Designation[]; canManage: boolean }) {
  const [editing, setEditing] = useState<Designation>()
  const [name, setName] = useState('')
  const [retiring, setRetiring] = useState<string>()
  const client = useQueryClient()
  const save = useMutation({
    mutationFn: async (input: { name: string; id?: string }) => {
      if (input.id) await api.patch(`${catalogUrl}/${input.id}`, { name: input.name })
      else await api.post(catalogUrl, { name: input.name })
    },
    onSuccess: async () => {
      setEditing(undefined)
      setName('')
      await client.invalidateQueries({ queryKey: queryRoot })
    },
  })
  const retire = useMutation({
    mutationFn: (id: string) => api.delete(`${catalogUrl}/${id}`),
    onSuccess: async () => {
      setRetiring(undefined)
      await client.invalidateQueries({ queryKey: queryRoot })
    },
  })

  return (
    <section className="space-y-3 rounded-lg border p-4">
      <h2 className="text-lg font-semibold">Designation catalog</h2>
      {!designations.length && <p>No designations yet.</p>}
      {(save.error || retire.error) && <FormAlert message={errorMessage(save.error || retire.error)} />}
      <ul className="divide-y">
        {designations.map((designation) => (
          <li key={designation.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
            <span>{designation.name}</span>
            {canManage && (
              <div className="flex gap-2">
                <Button variant="outline" onClick={() => { setEditing(designation); setName(designation.name) }}>Edit</Button>
                {retiring === designation.id ? (
                  <>
                    <Button variant="destructive" disabled={retire.isPending} onClick={() => retire.mutate(designation.id)}>Confirm retirement</Button>
                    <Button variant="ghost" onClick={() => setRetiring(undefined)}>Cancel</Button>
                  </>
                ) : (
                  <Button variant="ghost" onClick={() => setRetiring(designation.id)}>Retire</Button>
                )}
              </div>
            )}
          </li>
        ))}
      </ul>
      {canManage && (
        <form className="flex flex-wrap items-end gap-2" onSubmit={(event) => {
          event.preventDefault()
          save.mutate({ id: editing?.id, name: name.trim() })
        }}>
          <label className="grid gap-1">
            Designation name
            <Input value={name} onChange={(event) => setName(event.target.value)} required maxLength={120} />
          </label>
          <Button disabled={save.isPending || !name.trim()}>{editing ? 'Save changes' : 'Add designation'}</Button>
          {editing && <Button type="button" variant="ghost" onClick={() => { setEditing(undefined); setName('') }}>Cancel</Button>}
        </form>
      )}
    </section>
  )
}

function FacultyTerm({ termId, userId, canAssign, readOnly, designations }: {
  termId: string
  userId: number
  canAssign: boolean
  readOnly: boolean
  designations: Designation[]
}) {
  const [page, setPage] = useState(1)
  const [facultyId, setFacultyId] = useState(userId)
  const [designationId, setDesignationId] = useState('')
  const canManageResearch = useCan(Abilities.RESEARCH_ACTIVITIES_MANAGE)
  const url = `/academic-terms/${termId}/faculty`
  const client = useQueryClient()
  const faculty = useQuery({
    queryKey: [...queryRoot, termId, 'faculty', page],
    queryFn: async () => (await api.get<FacultyPage>(url, { params: { page } })).data,
    enabled: canAssign || canManageResearch,
  })
  const profile = useQuery({
    queryKey: [...queryRoot, termId, 'profile', facultyId],
    queryFn: async () => (await api.get<Profile>(`${url}/${facultyId}`)).data,
  })
  const assign = useMutation({
    mutationFn: () => api.put(`${url}/${facultyId}/designation`, { faculty_designation_id: designationId }),
    onSuccess: async () => {
      setDesignationId('')
      await client.invalidateQueries({ queryKey: queryRoot })
    },
  })

  return (
    <section className="space-y-4 rounded-lg border p-4">
      {(canAssign || canManageResearch) && (
        <QueryContent query={faculty} loadingLabel="Loading faculty">
          {({ data, last_page }) => (
            <div className="space-y-2">
              <h2 className="text-lg font-semibold">Faculty assignments</h2>
              {!data.length && <p>No faculty members on this page.</p>}
              <ul className="divide-y">
                {data.map((member) => (
                  <li key={member.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                    <span>{member.name} · {member.designation_name ?? 'Unassigned'}</span>
                    <Button variant="outline" disabled={assign.isPending} onClick={() => {
                      setFacultyId(member.id)
                      setDesignationId('')
                      assign.reset()
                    }}>View profile</Button>
                  </li>
                ))}
              </ul>
              {last_page > 1 && (
                <div className="flex items-center gap-2">
                  <Button variant="outline" disabled={page === 1} onClick={() => setPage(page - 1)}>Previous</Button>
                  <span>Page {page} of {last_page}</span>
                  <Button variant="outline" disabled={page >= last_page} onClick={() => setPage(page + 1)}>Next</Button>
                </div>
              )}
            </div>
          )}
        </QueryContent>
      )}
      <QueryContent query={profile} loadingLabel="Loading faculty profile">
        {(data) => (
          <div className="space-y-2">
            <h2 className="text-lg font-semibold">{data.name}</h2>
            <p>Designation: {data.designation?.designation_name ?? 'Unassigned'}</p>
            <h3 className="font-medium">Workload summary</h3>
            {data.scheduled_sessions !== null && <p>Scheduled sessions: {data.scheduled_sessions}</p>}
            {data.workload_policy ? (
              <dl className="grid grid-cols-[auto_1fr] gap-x-3">
                <dt>Teaching limit</dt>
                <dd>{data.workload_policy.teaching_limit} {data.workload_policy.teaching_unit}</dd>
                <dt>Research limit</dt>
                <dd>{data.workload_policy.research_limit} {data.workload_policy.research_unit}</dd>
              </dl>
            ) : <p className="text-muted-foreground">{data.workload_policy_status}</p>}
            {data.workload_policy && data.scheduled_sessions !== null && (
              data.teaching_assessment ? (
                <div>
                  <p>Teaching workload: {data.teaching_assessment.actual} {data.workload_policy.teaching_unit}</p>
                  {data.teaching_assessment.status === 'exceeded' && (
                    <p role="status">Teaching limit exceeded by {data.teaching_assessment.excess} {data.workload_policy.teaching_unit}.</p>
                  )}
                  {data.teaching_assessment.status === 'at_limit' && <p>Teaching workload is at the limit.</p>}
                  {data.teaching_assessment.status === 'normal' && <p>Teaching workload is within the limit.</p>}
                </div>
              ) : <p className="text-muted-foreground">Teaching credit conversion is not configured.</p>
            )}
            {data.research && (
              <ResearchActivities key={facultyId} summary={data.research}
                assessment={data.research_assessment}
                url={`${url}/${facultyId}/research-activities`}
                unit={data.workload_policy?.research_unit}
                editable={canManageResearch && !readOnly && !!faculty.data?.data.some((member) => member.id === facultyId)} />
            )}
          </div>
        )}
      </QueryContent>
      {canAssign && !readOnly && faculty.data?.data.some((member) => member.id === facultyId) && (
        <form className="flex flex-wrap items-end gap-2" onSubmit={(event) => {
          event.preventDefault()
          assign.mutate()
        }}>
          <label className="grid gap-1">
            Assign designation
            <select className="rounded-md border bg-background p-2" required value={designationId}
              onChange={(event) => setDesignationId(event.target.value)}>
              <option value="">Select a designation</option>
              {designations.map((designation) => <option key={designation.id} value={designation.id}>{designation.name}</option>)}
            </select>
          </label>
          <Button disabled={!designationId || assign.isPending}>Save assignment</Button>
        </form>
      )}
      {assign.error && <FormAlert message={errorMessage(assign.error)} />}
    </section>
  )
}
