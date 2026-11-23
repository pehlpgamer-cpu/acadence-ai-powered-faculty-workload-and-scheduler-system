import { CapacityCharts } from './dashboard/CapacityCharts'
import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { api } from '#/lib/api'
import {
  scheduleDays,
  type ScheduleDay,
  type WorkloadSchedule,
} from '#/lib/workload-schedules'
import { Button } from '#/components/ui/button'
import { SelectField } from '#/components/common/SelectField'
import { QueryContent } from '#/components/common/QueryContent'

export type Slot = {
  day: ScheduleDay
  start: string
  end: string
  faculty?: string
  room?: string
  section?: string
}
type Entry = WorkloadSchedule & {
  course_offering?: {
    course?: { course_code: string }
    college_section?: { label: string }
  } | null
}
type Assessment = {
  actual: string
  limit: string
  excess: string
  status: string
}
type Faculty = {
  faculty_id: number
  faculty_name: string
  teaching_assessment: Assessment | null
  research_assessment: Assessment | null
  policy: { teaching_unit: string; research_unit: string } | null
  research: {
    activities: {
      id: number
      title: string
      credited_workload: string
      blocks: { day: ScheduleDay; time_start: string; time_end: string }[]
    }[]
  }
}
type Calendar = {
  versions: { id: number; version: number; status: string }[]
  version: { id: number; status: string } | null
  live: boolean
  resources: { value: string; label: string }[]
  resource: string
  faculty: Faculty | null
  entries: Entry[]
}
type Event = {
  id: string
  title: string
  detail: string
  day: ScheduleDay
  start: string
  end: string
  entry?: Entry
  activity?: number
}
const minute = (value: string) =>
  Number(value.slice(0, 2)) * 60 + Number(value.slice(3, 5))
const clock = (value: number) =>
  [Math.floor(value / 60), value % 60]
    .map((n) => String(n).padStart(2, '0'))
    .join(':')

export function WorkloadCalendar({
  termId,
  personal,
  canAdd,
  canEdit,
  onAdd,
  onEdit,
  onRemove,
  onResearch,
  canRemove,
  onVersionChange,
  canResearch,
}: {
  onVersionChange: (live: boolean) => void
  canResearch: boolean
  termId: string
  personal: boolean
  canAdd: boolean
  canEdit: boolean
  canRemove: boolean
  onAdd: (slot: Slot) => void
  onEdit: (entry: WorkloadSchedule) => void
  onRemove: (entry: WorkloadSchedule) => void
  onResearch: (faculty: string, activity: number) => void
}) {
  const [view, setView] = useState('faculty'),
    [resource, setResource] = useState(''),
    [version, setVersion] = useState('')
  const [search, setSearch] = useState(''),
    [detail, setDetail] = useState<string>()
  const query = useQuery({
    queryKey: ['workload-calendar', termId, personal, view, resource, version],
    queryFn: async ({ signal }) =>
      (
        await api.get<Calendar>(`/academic-terms/${termId}/workload-calendar`, {
          signal,
          params: {
            view,
            resource: resource || undefined,
            version: version || undefined,
          },
        })
      ).data,
  })
  return (
    <QueryContent query={query} loadingLabel="Loading workload calendar">
      {(data) => {
        const events: Event[] = data.entries.map((entry) => ({
          id: entry.id,
          entry,
          day: entry.day,
          start: entry.time_start,
          end: entry.time_end,
          title:
            entry.course_offering?.course?.course_code ??
            entry.course?.course_code ??
            entry.workload_type?.type ??
            'Workload entry',
          detail: [
            entry.faculty?.name,
            entry.course_offering?.college_section?.label,
            entry.room?.name ?? (entry.is_on_site ? 'On site' : 'Remote'),
            entry.is_locked ? 'Locked' : '',
          ]
            .filter(Boolean)
            .join(' · '),
        }))
        for (const activity of data.faculty?.research.activities ?? [])
          activity.blocks.forEach((b, i) =>
            events.push({
              id: `r${activity.id}-${i}`,
              activity: activity.id,
              title: activity.title,
              detail: 'Research',
              day: b.day,
              start: b.time_start,
              end: b.time_end,
            }),
          )
        events.sort((a, b) => minute(a.start) - minute(b.start))
        const days = scheduleDays.filter(
          (day, i) => i < 5 || events.some((e) => e.day === day),
        )
        const from =
          Math.floor(
            Math.min(450, ...events.map((e) => minute(e.start))) / 30,
          ) * 30
        const to =
          Math.ceil(Math.max(1080, ...events.map((e) => minute(e.end))) / 30) *
          30
        const times = Array.from(
          { length: (to - from) / 30 },
          (_, i) => from + 30 * i,
        )
        const selected = events.find((e) => e.id === detail)
        const add = (day: ScheduleDay, start: number) =>
          onAdd({
            day,
            start: clock(start),
            end: clock(Math.min(start + 30, 1439)),
            [view]: data.resource,
          })
        const entryButton = (e: Event) => (
          <button
            type="button"
            onClick={() => setDetail(e.id)}
            className="h-full w-full overflow-hidden rounded border border-primary/40 bg-secondary px-1 text-left text-xs focus-visible:outline-2"
            aria-label={[e.title, e.detail, e.day, e.start, e.end].join(' ')}
          >
            <strong>{e.title}</strong>
            <br />
            {e.start.slice(0, 5)}–{e.end.slice(0, 5)} · {e.detail}
          </button>
        )
        return (
          <section className="space-y-3 rounded-lg border bg-card p-4">
            <div className="flex flex-wrap items-end gap-3">
              {!personal && (
                <>
                  <SelectField
                    name="calendar_view"
                    label="View by"
                    value={view}
                    options={['faculty', 'section', 'room'].map((v) => ({
                      value: v,
                      label: v,
                    }))}
                    onChange={(e) => {
                      setView(e.target.value)
                      setResource('')
                      setSearch('')
                      setDetail(undefined)
                    }}
                  />
                  <label>
                    Find {view}
                    <input
                      className="block rounded border p-1"
                      value={search}
                      onChange={(e) => setSearch(e.target.value)}
                    />
                  </label>
                  <SelectField
                    name="calendar_resource"
                    label="Calendar"
                    value={data.resource}
                    options={data.resources.filter(
                      (r) =>
                        r.value === data.resource ||
                        r.label?.toLowerCase().includes(search.toLowerCase()),
                    )}
                    onChange={(e) => {
                      setResource(e.target.value)
                      setDetail(undefined)
                    }}
                  />
                </>
              )}
              {data.versions.length > 0 && (
                <SelectField
                  name="calendar_version"
                  label="Workload version"
                  value={String(data.version?.id ?? '')}
                  options={data.versions.map((v) => ({
                    value: String(v.id),
                    label: `v${v.version} · ${v.status}`,
                  }))}
                  onChange={(e) => {
                    onVersionChange(
                      data.versions.find((v) => String(v.id) === e.target.value)
                        ?.status === 'draft',
                    )
                    setVersion(e.target.value)
                    setResource('')
                    setDetail(undefined)
                  }}
                />
              )}
              {canAdd && data.live && (
                <Button onClick={() => add('mon', 450)}>
                  Add workload entry
                </Button>
              )}
            </div>
            {data.faculty && (
              <div className="flex flex-wrap gap-4 text-sm">
                {(['teaching', 'research'] as const).map((k) => {
                  const a = data.faculty![`${k}_assessment`]
                  return (
                    <span key={k} className="capitalize">
                      {k}:{' '}
                      {a
                        ? `${a.actual} / ${a.limit} ${data.faculty?.policy?.[`${k}_unit`] ?? ''} · ${a.status === 'exceeded' ? 'over limit by ' + a.excess : a.status === 'at_limit' ? 'at limit' : 'below limit'}`
                        : 'Unconfigured'}
                    </span>
                  )
                })}
              </div>
            )}
            {!events.length && <p>No activities for this selection.</p>}
            <div className="hidden overflow-x-auto md:block">
              <div
                className="grid min-w-[600px]"
                style={{
                  gridTemplateColumns: `4rem repeat(${days.length},minmax(0,1fr))`,
                }}
              >
                <span>Time</span>
                {days.map((day) => (
                  <strong className="text-center uppercase" key={day}>
                    {day}
                  </strong>
                ))}
                <div>
                  {times.map((t) => (
                    <div key={t} className="h-10 text-xs">
                      {clock(t)}
                    </div>
                  ))}
                </div>
                {days.map((day) => (
                  <div key={day} className="relative border-l">
                    {times.map((t) => (
                      <button
                        type="button"
                        key={t}
                        disabled={!canAdd || !data.live}
                        aria-label={`Add workload entry ${day} ${clock(t)}`}
                        className="block h-10 w-full border-t hover:bg-accent/50"
                        onClick={() => add(day, t)}
                      />
                    ))}
                    {events
                      .filter((e) => e.day === day)
                      .map((e) => (
                        <div
                          key={e.id}
                          className="absolute inset-x-0"
                          style={{
                            top: ((minute(e.start) - from) * 40) / 30,
                            height:
                              ((minute(e.end) - minute(e.start)) * 40) / 30,
                          }}
                        >
                          {entryButton(e)}
                        </div>
                      ))}
                  </div>
                ))}
              </div>
            </div>
            <div className="space-y-3 md:hidden">
              {days.map((day) => (
                <div key={day}>
                  <strong className="uppercase">{day}</strong>
                  {events
                    .filter((e) => e.day === day)
                    .map((e) => (
                      <div key={e.id}>{entryButton(e)}</div>
                    ))}
                </div>
              ))}
            </div>
            {selected && (
              <div className="space-x-2 rounded border p-3">
                <strong>{selected.title}</strong> {selected.detail} ·{' '}
                {selected.day} {selected.start.slice(0, 5)}–
                {selected.end.slice(0, 5)}
                {data.live && canEdit && selected.entry && (
                  <Button onClick={() => onEdit(selected.entry!)}>
                    Edit workload entry
                  </Button>
                )}
                {data.live && canRemove && selected.entry && (
                  <Button
                    variant="outline"
                    onClick={() => onRemove(selected.entry!)}
                  >
                    Remove workload entry
                  </Button>
                )}
                {data.live && canResearch && selected.activity && (
                  <Button
                    onClick={() =>
                      onResearch(data.resource, selected.activity!)
                    }
                  >
                    Edit research workload
                  </Button>
                )}
                <Button variant="ghost" onClick={() => setDetail(undefined)}>
                  Close
                </Button>
              </div>
            )}
            {data.faculty?.research.activities
              .filter((a) => !a.blocks.length)
              .map((a) => (
                <p key={a.id}>
                  {a.title} · {a.credited_workload}{' '}
                  {data.faculty?.policy?.research_unit} · Research without a time block
                </p>
              ))}
          </section>
        )
      }}
    </QueryContent>
  )
}

export function PersonalCapacity({ termId }: { termId: string }) {
  const query = useQuery({
    queryKey: ['workload-calendar', termId, 'personal-summary'],
    queryFn: async () =>
      (
        await api.get<Calendar>(
          '/academic-terms/' + termId + '/workload-calendar',
          { params: { personal: 1 } },
        )
      ).data,
  })
  return (
    <QueryContent query={query} loadingLabel="Loading personal workload">
      {(data) => {
        const f = data.faculty
        return f ? (
          <CapacityCharts
            members={[
              {
                id: f.faculty_id,
                name: f.faculty_name,
                teaching: f.teaching_assessment,
                research: f.research_assessment,
                teaching_unit: f.policy?.teaching_unit,
                research_unit: f.policy?.research_unit,
              },
            ]}
          />
        ) : (
          <p>No published faculty workload for this term.</p>
        )
      }}
    </QueryContent>
  )
}
