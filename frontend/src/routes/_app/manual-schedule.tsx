import { SearchFilter } from '#/components/common/SearchFilter'
import { useSelectedTerm, useSelectTerm } from '#/hooks/use-academic-terms'
import {
  defaultTerm,
  semesterLabels,
  type AcademicTerm,
} from '#/lib/academic-terms'

import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from '#/components/ui/dialog'
import { useEffect, useState } from 'react'
import { WorkloadCalendar, type Slot } from '#/components/WorkloadCalendar'
import { useWorkloadPreview } from '#/hooks/use-workload-preview'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute, Link, useBlocker } from '@tanstack/react-router'
import {
  ResearchActivities,
  type ResearchAssessment,
  type ResearchSummary,
} from '#/components/academic-terms/ResearchActivities'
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
import {
  scheduleDays,
  workloadScheduleApi,
  type WorkloadSchedule,
  type WorkloadScheduleInput,
} from '#/lib/workload-schedules'

export const Route = createFileRoute('/_app/manual-schedule')({
  staticData: { title: 'Workload Calendar' },
  component: ManualSchedulePage,
})

type Named = { id: string | number; name: string }
type Room = Named
type WorkloadType = { id: string; type: string }
type Version = { id: number; status: string }
type Assessment = {
  actual: string
  limit: string
  excess: string
  status: string
}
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
    const { data } = await api.get<Page<T>>(path, {
      params: { ...params, page },
    })
    items.push(...data.data)
    if (page >= data.last_page) return items
    page++
  }
}

function CalendarTermFilters({ term }: { term: AcademicTerm }) {
  const { terms } = useSelectedTerm()
  const selectTerm = useSelectTerm()
  const year = term.academic_year
  const years = [...new Set(terms.map((item) => item.academic_year))]
  return (
    <div className="flex flex-wrap gap-3">
      <SearchFilter
        label="Academic year"
        clearable={false}
        value={year}
        placeholder="Select academic year"
        options={years.map((value) => ({ value, label: value }))}
        onChange={(value) => {
          const matching = terms.filter((item) => item.academic_year === value)
          const next =
            matching.find((item) => item.semester === term.semester) ??
            defaultTerm(matching)
          if (next) selectTerm(next.id)
        }}
      />
      <SearchFilter
        label="Semester"
        clearable={false}
        value={term.id}
        placeholder="Select semester"
        options={terms
          .filter((item) => item.academic_year === year)
          .map((item) => ({
            value: item.id,
            label: semesterLabels[item.semester],
          }))}
        onChange={(value) => {
          if (value) selectTerm(value)
        }}
      />
    </div>
  )
}

function ManualSchedulePage() {
  const canView = useCan(Abilities.WORKLOAD_SCHEDULES_INDEX)
  const own = useCan(Abilities.WORKLOAD_SCHEDULES_OWNER_INDEX)
  if (!canView && !own)
    return (
      <FormAlert message="You do not have permission to view this workload." />
    )

  return (
    <>
      <PageHeader title={canView ? 'Workload Calendar' : 'My Workload'} />
      <TermScope>
        {(term, readOnly) => (
          <>
            <CalendarTermFilters term={term} />
            <TermSchedule
              key={term.id}
              termId={term.id}
              readOnly={readOnly}
              personal={!canView}
            />
          </>
        )}
      </TermScope>
    </>
  )
}

function TermSchedule({
  termId,
  readOnly,
  personal,
}: {
  termId: string
  readOnly: boolean
  personal: boolean
}) {
  const canCreate = useCan(Abilities.WORKLOAD_SCHEDULES_CREATE)
  const canUpdate = useCan(Abilities.WORKLOAD_SCHEDULES_UPDATE)
  const canDelete = useCan(Abilities.WORKLOAD_SCHEDULES_DELETE)
  const canResearch = useCan(Abilities.RESEARCH_ACTIVITIES_MANAGE)
  const [liveSelection, setLiveSelection] = useState(true)
  const [slot, setSlot] = useState<Slot>()
  const [researchEditorKey, setResearchEditorKey] = useState(0)
  const [researchId, setResearchId] = useState<number>()
  const [editing, setEditing] = useState<WorkloadSchedule | null>()
  const [researchFaculty, setResearchFaculty] = useState('')
  const [deleting, setDeleting] = useState<string>()
  const client = useQueryClient()
  const versions = useQuery({
    enabled: !personal,
    queryKey: ['schedule-versions', termId, 1],
    queryFn: async () =>
      (
        await api.get<Page<Version>>(
          `/academic-terms/${termId}/schedule-versions`,
        )
      ).data,
  })
  const faculty = useQuery({
    queryKey: ['manual-schedule', termId, 'faculty'],
    queryFn: () => options<Named>(`/academic-terms/${termId}/faculty`),
    enabled: canCreate || canUpdate || canResearch,
  })
  const termLocked =
    versions.data?.data[0] && versions.data.data[0].status !== 'draft'
  const editable =
    liveSelection && !readOnly && versions.isSuccess && !termLocked
  const refresh = async () => {
    setEditing(undefined)
    setDeleting(undefined)
    await Promise.all([
      client.invalidateQueries({ queryKey: ['workload-calendar'] }),
      client.invalidateQueries({ queryKey: ['dashboard'] }),
      client.invalidateQueries({ queryKey: ['workload-schedules'] }),
      client.invalidateQueries({ queryKey: ['schedule-versions', termId] }),
      client.invalidateQueries({ queryKey: ['faculty-designations'] }),
      client.invalidateQueries({ queryKey: ['course-offerings'] }),
    ])
  }
  const remove = useMutation({
    mutationFn: workloadScheduleApi.remove,
    onSuccess: async () => {
      await refresh()
    },
  })
  const facultyOptions = (faculty.data ?? []).map((member) => ({
    value: String(member.id),
    label: member.name,
  }))

  return (
    <>
      {versions.error && <FormAlert message={errorMessage(versions.error)} />}
      {termLocked && (
        <p>
          Start a draft from{' '}
          <Link to="/schedule-versions" className="underline">
            Workload Versions
          </Link>{' '}
          to edit this workload.
        </p>
      )}
      <WorkloadCalendar
        termId={termId}
        personal={personal}
        canResearch={editable && canResearch}
        onVersionChange={(live) => {
          setLiveSelection(live)
          setEditing(undefined)
          setDeleting(undefined)
          setResearchFaculty('')
          setResearchId(undefined)
        }}
        canAdd={editable && canCreate && editing === undefined}
        canEdit={editable && canUpdate && editing === undefined}
        canRemove={editable && canDelete && editing === undefined}
        onAdd={(s) => {
          setSlot(s)
          setEditing(null)
        }}
        onEdit={(row) => {
          setSlot(undefined)
          setEditing(row)
        }}
        onRemove={(row) => setDeleting(row.id)}
        onResearch={(id, activity) => {
          setResearchFaculty(id)
          setResearchId(activity)
          setResearchEditorKey((key) => key + 1)
        }}
      />
      {deleting && (
        <div role="alert">
          Remove this workload entry?{' '}
          <Button
            onClick={() => remove.mutate(deleting)}
            disabled={remove.isPending}
          >
            Confirm removal
          </Button>{' '}
          <Button onClick={() => setDeleting(undefined)}>Cancel</Button>
        </div>
      )}
      {remove.error && <FormAlert message={errorMessage(remove.error)} />}
      <section>
        {editable && editing !== undefined && (
          <QueryContent query={faculty} loadingLabel="Loading faculty">
            {() => (
              <EntryForm
                key={editing?.id ?? 'new'}
                termId={termId}
                entry={editing}
                slot={slot}
                faculty={facultyOptions}
                onSaved={refresh}
                onClose={() => setEditing(undefined)}
              />
            )}
          </QueryContent>
        )}
      </section>
      {canResearch && liveSelection && (
        <section className="space-y-3 rounded-lg border p-4">
          <h2 className="font-semibold">Research blocks</h2>
          <QueryContent query={faculty} loadingLabel="Loading faculty">
            {() => (
              <SelectField
                name="research_faculty"
                label="Faculty"
                options={facultyOptions}
                placeholder="Select faculty"
                value={researchFaculty}
                onChange={(event) => {
                  setResearchId(undefined)
                  setResearchFaculty(event.target.value)
                }}
              />
            )}
          </QueryContent>
          {researchFaculty && (
            <FacultyResearch
              key={researchFaculty + String(researchEditorKey)}
              initialId={researchId}
              termId={termId}
              facultyId={researchFaculty}
              editable={editable}
            />
          )}
        </section>
      )}
    </>
  )
}

function FacultyResearch({
  termId,
  facultyId,
  editable,
  initialId,
}: {
  termId: string
  facultyId: string
  editable: boolean
  initialId?: number
}) {
  const url = `/academic-terms/${termId}/faculty/${facultyId}`
  const query = useQuery({
    queryKey: ['faculty-designations', termId, 'profile', Number(facultyId)],
    queryFn: async () =>
      (
        await api.get<{
          research: ResearchSummary | null
          research_assessment: ResearchAssessment | null
          workload_policy: { research_unit: string } | null
        }>(url)
      ).data,
  })

  return (
    <QueryContent query={query} loadingLabel="Loading research workload">
      {(profile) =>
        profile.research && (
          <ResearchActivities
            initialId={initialId}
            summary={profile.research}
            assessment={profile.research_assessment}
            unit={profile.workload_policy?.research_unit}
            url={`${url}/research-activities`}
            editable={editable}
          />
        )
      }
    </QueryContent>
  )
}

function EntryForm({
  termId,
  entry,
  faculty,
  slot,
  onSaved,
  onClose,
}: {
  termId: string
  entry: WorkloadSchedule | null
  slot?: Slot
  faculty: SelectOption[]
  onSaved: () => Promise<void>
  onClose: () => void
}) {
  const [dirty, setDirty] = useState(false)
  const [workloadTypeId, setWorkloadTypeId] = useState(
    entry?.workload_type_id ?? '',
  )
  useBlocker({
    shouldBlockFn: () =>
      dirty && !window.confirm('Discard unsaved workload changes?'),
    enableBeforeUnload: dirty,
  })
  const catalogs = useQuery({
    queryKey: ['manual-schedule', termId, 'catalogs'],
    queryFn: async () => {
      const [offerings, rooms, types] = await Promise.all([
        options<CourseOffering>('/course-offerings', {
          'filter[academic_term_id]': termId,
        }),
        options<Room>('/rooms'),
        options<WorkloadType>('/workload-types'),
      ])
      return { offerings, rooms, types }
    },
  })
  const save = useMutation({
    mutationFn: async (input: WorkloadScheduleInput) => {
      if (entry) await workloadScheduleApi.update(entry.id, input)
      else await workloadScheduleApi.create(termId, input)
    },
    onSuccess: async () => {
      setDirty(false)
      await onSaved()
    },
  })
  const selectedType = catalogs.data?.types.find(
    (type) => type.id === workloadTypeId,
  )
  const requiresOffering = ['lecture', 'laboratory'].includes(
    selectedType?.type.toLowerCase() ?? '',
  )
  const [form, setForm] = useState<HTMLFormElement | null>(null)
  const [input, setInput] = useState<WorkloadScheduleInput | null>(null)
  useEffect(() => {
    setInput(form?.checkValidity() ? entryInput(form) : null)
  }, [form, workloadTypeId, requiresOffering])
  const preview = useWorkloadPreview<Preview>(
    entry
      ? '/workload-schedules/' + entry.id + '/preview'
      : '/workload-schedules/preview',
    input && (entry ? input : { ...input, academic_term_id: termId }),
  )
  const error = save.error ?? preview.error
  const fields = fieldErrors(error)

  return (
    <Dialog
      open
      onOpenChange={(open) => {
        if (
          !open &&
          !save.isPending &&
          (!dirty || window.confirm('Discard unsaved workload changes?'))
        )
          onClose()
      }}
    >
      <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>
            {entry ? 'Edit workload entry' : 'Add workload entry'}
          </DialogTitle>
        </DialogHeader>
        <QueryContent query={catalogs} loadingLabel="Loading workload options">
          {({ offerings, rooms, types }) => (
            <form
              ref={setForm}
              className="grid gap-3 border-t pt-3 sm:grid-cols-2"
              onChange={(event) => {
                setDirty(true)
                save.reset()
                setInput(
                  event.currentTarget.checkValidity()
                    ? entryInput(event.currentTarget)
                    : null,
                )
              }}
              onSubmit={(event) => {
                event.preventDefault()
                if (
                  input &&
                  preview.ready &&
                  JSON.stringify(entryInput(event.currentTarget)) ===
                    JSON.stringify(input)
                )
                  save.mutate(input)
              }}
            >
              {error && !Object.keys(fields).length && (
                <FormAlert message={errorMessage(error)} />
              )}
              <SelectField
                name="faculty_id"
                label="Faculty"
                options={faculty}
                placeholder="Select faculty"
                required
                defaultValue={entry?.faculty_id ?? slot?.faculty ?? ''}
                error={fields.faculty_id}
              />
              <SelectField
                name="course_offering_id"
                label="Course and section"
                placeholder="No course offering"
                required={requiresOffering}
                options={offerings
                  .filter(
                    (o) =>
                      !slot?.section || o.college_section_id === slot.section,
                  )
                  .map((offering) => ({
                    value: offering.id,
                    label: offeringLabel(offering),
                  }))}
                defaultValue={entry?.course_offering_id ?? slot?.offering ?? ''}
                error={fields.course_offering_id}
              />
              <SelectField
                name="workload_type_id"
                label="Workload type"
                placeholder="Select workload type"
                required
                options={types.map((type) => ({
                  value: type.id,
                  label: type.type,
                }))}
                value={workloadTypeId}
                onChange={(event) => setWorkloadTypeId(event.target.value)}
                error={fields.workload_type_id}
              />
              <SelectField
                name="room_id"
                label="Room"
                placeholder="No room"
                options={rooms.map((room) => ({
                  value: String(room.id),
                  label: room.name,
                }))}
                defaultValue={entry?.room_id ?? slot?.room ?? ''}
                error={fields.room_id}
              />
              <SelectField
                name="day"
                label="Day"
                options={scheduleDays.map((day) => ({
                  value: day,
                  label: day.toUpperCase(),
                }))}
                defaultValue={entry?.day ?? slot?.day ?? 'mon'}
                error={fields.day}
              />
              <label className="grid gap-1">
                Start
                <Input
                  name="time_start"
                  type="time"
                  required
                  defaultValue={entry?.time_start.slice(0, 5) ?? slot?.start}
                />
                {fields.time_start && (
                  <span className="text-destructive">{fields.time_start}</span>
                )}
              </label>
              <label className="grid gap-1">
                End
                <Input
                  name="time_end"
                  type="time"
                  required
                  defaultValue={entry?.time_end.slice(0, 5) ?? slot?.end}
                />
                {fields.time_end && (
                  <span className="text-destructive">{fields.time_end}</span>
                )}
              </label>
              <div className="grid gap-1">
                <label>
                  <input
                    name="is_on_site"
                    type="checkbox"
                    defaultChecked={entry?.is_on_site ?? true}
                  />{' '}
                  On site
                </label>
                <label>
                  <input
                    name="is_locked"
                    type="checkbox"
                    defaultChecked={entry?.is_locked}
                  />{' '}
                  Lock for generation
                </label>
              </div>
              {(fields.academic_term_id || fields.schedule_version) && (
                <FormAlert
                  message={fields.academic_term_id ?? fields.schedule_version}
                />
              )}
              {preview.data && <WorkloadPreview preview={preview.data} />}
              <div className="flex flex-wrap gap-2 sm:col-span-2">
                {preview.checking && (
                  <span role="status">Checking workload…</span>
                )}
                {preview.error && (
                  <Button
                    type="button"
                    variant="outline"
                    onClick={() => void preview.retry()}
                  >
                    Retry check
                  </Button>
                )}
                <Button
                  type="submit"
                  disabled={!preview.ready || save.isPending}
                >
                  Save workload entry
                </Button>
                <Button
                  type="button"
                  variant="ghost"
                  onClick={() => {
                    if (
                      !dirty ||
                      window.confirm('Discard unsaved workload changes?')
                    )
                      onClose()
                  }}
                >
                  Cancel
                </Button>
              </div>
            </form>
          )}
        </QueryContent>
      </DialogContent>
    </Dialog>
  )
}

function WorkloadPreview({ preview }: { preview: Preview }) {
  return (
    <div
      className="space-y-1 rounded-md border p-3 sm:col-span-2"
      role="status"
    >
      <h3 className="font-medium">Projected faculty workload</h3>
      <p>{preview.designation ?? 'Unassigned designation'}</p>
      {(
        [
          ['Teaching', preview.teaching, preview.teaching_unit],
          ['Research', preview.research, preview.research_unit],
        ] as const
      ).map(([label, assessment, unit]) => (
        <p key={label}>
          {label}{' '}
          {assessment
            ? `${assessment.actual} / ${assessment.limit} ${unit ?? ''}${assessment.status === 'exceeded' ? ` · exceeds limit by ${assessment.excess}` : ''}`
            : 'assessment unavailable'}
        </p>
      ))}
    </div>
  )
}

function entryInput(form: HTMLFormElement): WorkloadScheduleInput {
  const data = new FormData(form)
  return {
    faculty_id: Number(data.get('faculty_id')),
    course_offering_id: String(data.get('course_offering_id') || '') || null,
    workload_type_id: String(data.get('workload_type_id')),
    room_id: String(data.get('room_id') || '') || null,
    day: data.get('day') as WorkloadScheduleInput['day'],
    time_start: String(data.get('time_start')).padEnd(8, ':00'),
    time_end: String(data.get('time_end')).padEnd(8, ':00'),
    is_on_site: data.has('is_on_site'),
    is_locked: data.has('is_locked'),
  }
}
