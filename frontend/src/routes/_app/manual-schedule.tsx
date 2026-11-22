import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute, Link, useBlocker } from '@tanstack/react-router'
import { ResearchActivities, type ResearchAssessment, type ResearchSummary } from '#/components/academic-terms/ResearchActivities'
import { TermScope } from '#/components/academic-terms/TermScope'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { QueryContent } from '#/components/common/QueryContent'
import { SelectField, type SelectOption } from '#/components/common/SelectField'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { useCan } from '#/hooks/use-auth'
import { api, errorMessage, fieldErrors, type Page } from '#/lib/api'
import { Abilities } from '#/lib/auth'
import { offeringLabel, type CourseOffering } from '#/lib/course-offerings'
import { scheduleDays, workloadScheduleApi, workloadSchedulesQueryOptions, type WorkloadSchedule, type WorkloadScheduleInput } from '#/lib/workload-schedules'

export const Route = createFileRoute('/_app/manual-schedule')({
  staticData: { title: 'Manual Schedule' },
  component: ManualSchedulePage,
})

type Named = { id: string | number; name: string }
type Room = Named
type WorkloadType = { id: string; type: string }
type Version = { id: number; status: string }
type Assessment = { actual: string; limit: string; excess: string; status: string }
type Preview = {
  designation: string | null
  teaching_unit: string | null
  teaching: Assessment | null
  research_unit: string | null
  research: Assessment | null
}

async function options<T>(path: string, params: Record<string, string> = {}) {
  const items: T[] = []
  let page = 1
  while (true) {
    const { data } = await api.get<Page<T>>(path, { params: { ...params, page } })
    items.push(...data.data)
    if (page >= data.last_page) return items
    page++
  }
}

function ManualSchedulePage() {
  const canView = useCan(Abilities.WORKLOAD_SCHEDULES_INDEX)
  if (!canView) return <FormAlert message="You do not have permission to view this schedule." />

  return (
    <>
      <PageHeader title="Manual Schedule" />
      <TermScope>
        {(term, readOnly) => <TermSchedule key={term.id} termId={term.id} readOnly={readOnly} />}
      </TermScope>
    </>
  )
}

function TermSchedule({ termId, readOnly }: { termId: string; readOnly: boolean }) {
  const canCreate = useCan(Abilities.WORKLOAD_SCHEDULES_CREATE)
  const canUpdate = useCan(Abilities.WORKLOAD_SCHEDULES_UPDATE)
  const canDelete = useCan(Abilities.WORKLOAD_SCHEDULES_DELETE)
  const canResearch = useCan(Abilities.RESEARCH_ACTIVITIES_MANAGE)
  const [page, setPage] = useState(1)
  const [editing, setEditing] = useState<WorkloadSchedule | null>()
  const [researchFaculty, setResearchFaculty] = useState('')
  const [deleting, setDeleting] = useState<string>()
  const client = useQueryClient()
  const rows = useQuery(workloadSchedulesQueryOptions({ termId, page }))
  const versions = useQuery({
    queryKey: ['schedule-versions', termId, 1],
    queryFn: async () => (await api.get<Page<Version>>(`/academic-terms/${termId}/schedule-versions`)).data,
  })
  const faculty = useQuery({
    queryKey: ['manual-schedule', termId, 'faculty'],
    queryFn: () => options<Named>(`/academic-terms/${termId}/faculty`),
    enabled: canCreate || canUpdate || canResearch,
  })
  const termLocked = versions.data?.data[0] && versions.data.data[0].status !== 'draft'
  const editable = !readOnly && versions.isSuccess && !termLocked
  const refresh = async () => {
    setEditing(undefined)
    setDeleting(undefined)
    await Promise.all([
      client.invalidateQueries({ queryKey: ['workload-schedules'] }),
      client.invalidateQueries({ queryKey: ['schedule-versions', termId] }),
      client.invalidateQueries({ queryKey: ['faculty-designations'] }),
      client.invalidateQueries({ queryKey: ['course-offerings'] }),
    ])
  }
  const remove = useMutation({
    mutationFn: workloadScheduleApi.remove,
    onSuccess: async () => {
      if (page > 1 && rows.data?.data.length === 1) setPage(page - 1)
      await refresh()
    },
  })
  const facultyOptions = (faculty.data ?? []).map((member) => ({ value: String(member.id), label: member.name }))

  return (
    <>
      {versions.error && <FormAlert message={errorMessage(versions.error)} />}
      {termLocked && <p>Start a draft from <Link to="/schedule-versions" className="underline">Schedule Versions</Link> to edit this timetable.</p>}
      <section className="space-y-3 rounded-lg border p-4">
        <h2 className="font-semibold">Timetable entries</h2>
        {editable && canCreate && editing === undefined && (
          <Button onClick={() => setEditing(null)}>Add teaching session</Button>
        )}
        {remove.error && <FormAlert message={errorMessage(remove.error)} />}
        <QueryContent query={rows} loadingLabel="Loading timetable">
          {(result) => (
            <>
              {!result.data.length && <p>No scheduled entries on this page.</p>}
              <ul className="divide-y">
                {result.data.map((row) => (
                  <li key={row.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                    <div>
                      <p>{row.day.toUpperCase()} {row.time_start.slice(0, 5)}–{row.time_end.slice(0, 5)} · {row.faculty?.name ?? `Faculty #${row.faculty_id}`}</p>
                      {row.course && <p>{row.course.course_code} · {row.course_offering?.college_section?.label}</p>}
                      <p className="text-sm text-muted-foreground">{row.room?.name ?? (row.is_on_site ? 'On site' : 'Remote')}{row.is_locked ? ' · Locked for generation' : ''}</p>
                    </div>
                    {editable && editing === undefined && (
                      <div className="flex flex-wrap gap-2">
                        {canUpdate && <Button variant="outline" onClick={() => setEditing(row)}>Edit</Button>}
                        {canDelete && (deleting === row.id ? (
                          <>
                            <Button variant="destructive" disabled={remove.isPending} onClick={() => remove.mutate(row.id)}>Confirm removal</Button>
                            <Button variant="ghost" onClick={() => setDeleting(undefined)}>Cancel</Button>
                          </>
                        ) : <Button variant="ghost" onClick={() => setDeleting(row.id)}>Remove</Button>)}
                      </div>
                    )}
                  </li>
                ))}
              </ul>
              {result.last_page > 1 && (
                <div className="flex items-center gap-2">
                  <Button variant="outline" disabled={page === 1} onClick={() => setPage(page - 1)}>Previous</Button>
                  <span>Page {page} of {result.last_page}</span>
                  <Button variant="outline" disabled={page >= result.last_page} onClick={() => setPage(page + 1)}>Next</Button>
                </div>
              )}
            </>
          )}
        </QueryContent>
        {editable && editing !== undefined && (
          <QueryContent query={faculty} loadingLabel="Loading faculty">
            {() => <EntryForm key={editing?.id ?? 'new'} termId={termId} entry={editing}
              faculty={facultyOptions} onSaved={refresh} onClose={() => setEditing(undefined)} />}
          </QueryContent>
        )}
      </section>
      {canResearch && (
        <section className="space-y-3 rounded-lg border p-4">
          <h2 className="font-semibold">Research blocks</h2>
          <QueryContent query={faculty} loadingLabel="Loading faculty">
            {() => <SelectField name="research_faculty" label="Faculty" options={facultyOptions} placeholder="Select faculty"
              value={researchFaculty} onChange={(event) => setResearchFaculty(event.target.value)} />}
          </QueryContent>
          {researchFaculty && <FacultyResearch key={researchFaculty} termId={termId} facultyId={researchFaculty} editable={editable} />}
        </section>
      )}
    </>
  )
}

function FacultyResearch({ termId, facultyId, editable }: { termId: string; facultyId: string; editable: boolean }) {
  const url = `/academic-terms/${termId}/faculty/${facultyId}`
  const query = useQuery({
    queryKey: ['faculty-designations', termId, 'profile', Number(facultyId)],
    queryFn: async () => (await api.get<{
      research: ResearchSummary | null
      research_assessment: ResearchAssessment | null
      workload_policy: { research_unit: string } | null
    }>(url)).data,
  })

  return (
    <QueryContent query={query} loadingLabel="Loading research workload">
      {(profile) => profile.research && (
        <ResearchActivities summary={profile.research} assessment={profile.research_assessment}
          unit={profile.workload_policy?.research_unit} url={`${url}/research-activities`} editable={editable} />
      )}
    </QueryContent>
  )
}

function EntryForm({ termId, entry, faculty, onSaved, onClose }: {
  termId: string
  entry: WorkloadSchedule | null
  faculty: SelectOption[]
  onSaved: () => Promise<void>
  onClose: () => void
}) {
  const [dirty, setDirty] = useState(false)
  useBlocker({
    shouldBlockFn: () => dirty && !window.confirm('Discard unsaved schedule changes?'),
    enableBeforeUnload: dirty,
  })
  const catalogs = useQuery({
    queryKey: ['manual-schedule', termId, 'catalogs'],
    queryFn: async () => {
      const [offerings, rooms, types] = await Promise.all([
        options<CourseOffering>('/course-offerings', { 'filter[academic_term_id]': termId }),
        options<Room>('/rooms'), options<WorkloadType>('/workload-types'),
      ])
      return { offerings, rooms, types }
    },
  })
  const save = useMutation({
    mutationFn: async (input: WorkloadScheduleInput) => {
      if (entry) await workloadScheduleApi.update(entry.id, input)
      else await workloadScheduleApi.create(termId, input)
    },
    onSuccess: async () => { setDirty(false); await onSaved() },
  })
  const preview = useMutation({
    mutationFn: async (input: WorkloadScheduleInput) => {
      const path = entry ? `/workload-schedules/${entry.id}/preview` : '/workload-schedules/preview'
      return (await api.post<Preview>(path, entry ? input : { ...input, academic_term_id: termId })).data
    },
  })
  const error = save.error ?? preview.error
  const fields = fieldErrors(error)

  return (
    <QueryContent query={catalogs} loadingLabel="Loading schedule options">
      {({ offerings, rooms, types }) => (
        <form className="grid gap-3 border-t pt-3 sm:grid-cols-2" onChange={() => {
          setDirty(true)
          save.reset()
          preview.reset()
        }} onSubmit={(event) => {
          event.preventDefault()
          const data = new FormData(event.currentTarget)
          const input: WorkloadScheduleInput = {
            faculty_id: Number(data.get('faculty_id')),
            course_offering_id: String(data.get('course_offering_id') || '') || null,
            workload_type_id: String(data.get('workload_type_id')),
            room_id: String(data.get('room_id') || '') || null,
            day: data.get('day') as WorkloadScheduleInput['day'],
            time_start: String(data.get('time_start')),
            time_end: String(data.get('time_end')),
            is_on_site: data.has('is_on_site'),
            is_locked: data.has('is_locked'),
          }
          const action = (event.nativeEvent as SubmitEvent).submitter
          if (action?.getAttribute('value') === 'preview') preview.mutate(input)
          else save.mutate(input)
        }}>
          {error && !Object.keys(fields).length && <FormAlert message={errorMessage(error)} />}
          <SelectField name="faculty_id" label="Faculty" options={faculty} placeholder="Select faculty" required
            defaultValue={entry?.faculty_id ?? ''} error={fields.faculty_id} />
          <SelectField name="course_offering_id" label="Course and section" placeholder={entry ? 'No offering' : 'Select offering'}
            required={!entry || !!entry.course_offering_id} options={offerings.map((offering) => ({ value: offering.id, label: offeringLabel(offering) }))}
            defaultValue={entry?.course_offering_id ?? ''} error={fields.course_offering_id} />
          <SelectField name="workload_type_id" label="Workload type" placeholder="Select workload type" required
            options={types.map((type) => ({ value: type.id, label: type.type }))}
            defaultValue={entry?.workload_type_id ?? ''} error={fields.workload_type_id} />
          <SelectField name="room_id" label="Room" placeholder="No room"
            options={rooms.map((room) => ({ value: String(room.id), label: room.name }))}
            defaultValue={entry?.room_id ?? ''} error={fields.room_id} />
          <SelectField name="day" label="Day" options={scheduleDays.map((day) => ({ value: day, label: day.toUpperCase() }))}
            defaultValue={entry?.day ?? 'mon'} error={fields.day} />
          <label className="grid gap-1">Start
            <Input name="time_start" type="time" required defaultValue={entry?.time_start.slice(0, 5)} />
            {fields.time_start && <span className="text-destructive">{fields.time_start}</span>}
          </label>
          <label className="grid gap-1">End
            <Input name="time_end" type="time" required defaultValue={entry?.time_end.slice(0, 5)} />
            {fields.time_end && <span className="text-destructive">{fields.time_end}</span>}
          </label>
          <div className="grid gap-1">
            <label><input name="is_on_site" type="checkbox" defaultChecked={entry?.is_on_site ?? true} /> On site</label>
            <label><input name="is_locked" type="checkbox" defaultChecked={entry?.is_locked} /> Lock for generation</label>
          </div>
          {(fields.academic_term_id || fields.schedule_version) && <FormAlert message={fields.academic_term_id ?? fields.schedule_version} />}
          {preview.data && <WorkloadPreview preview={preview.data} />}
          <div className="flex flex-wrap gap-2 sm:col-span-2">
            <Button type="submit" value="preview" variant="outline" disabled={preview.isPending || save.isPending}>Preview workload</Button>
            <Button type="submit" disabled={preview.isPending || save.isPending}>Save session</Button>
            <Button type="button" variant="ghost" onClick={() => {
              if (!dirty || window.confirm('Discard unsaved schedule changes?')) onClose()
            }}>Cancel</Button>
          </div>
        </form>
      )}
    </QueryContent>
  )
}

function WorkloadPreview({ preview }: { preview: Preview }) {
  return (
    <div className="space-y-1 rounded-md border p-3 sm:col-span-2" role="status">
      <h3 className="font-medium">Projected faculty workload</h3>
      <p>{preview.designation ?? 'Unassigned designation'}</p>
      {([
        ['Teaching', preview.teaching, preview.teaching_unit],
        ['Research', preview.research, preview.research_unit],
      ] as const).map(([label, assessment, unit]) => (
        <p key={label}>{label} {assessment
          ? `${assessment.actual} / ${assessment.limit} ${unit ?? ''}${assessment.status === 'exceeded' ? ` · exceeds limit by ${assessment.excess}` : ''}`
          : 'assessment unavailable'}</p>
      ))}
    </div>
  )
}
