import { WeeklyWorkloadChart } from '#/components/dashboard/WeeklyWorkloadChart'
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
import {
  SearchFilter,
  type FilterOption,
} from '#/components/common/SearchFilter'
import { QueryContent } from '#/components/common/QueryContent'

export type Slot = {
  day: ScheduleDay
  start: string
  end: string
  faculty?: string
  room?: string
  section?: string
  offering?: string
}
type Entry = WorkloadSchedule & {
  course_offering?: {
    course?: { course_code: string }
    college_section_id?: string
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
  research_faculty?: Faculty[]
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
  faculty?: string
}
const colorOptions = [
  { value: 'type', label: 'Workload type' },
  { value: 'faculty', label: 'Faculty' },
  { value: 'course', label: 'Course' },
  { value: 'offering', label: 'Course offering' },
  { value: 'section', label: 'Section' },
  { value: 'room', label: 'Room' },
]

const colorHues = [154, 220, 33, 282, 355, 190, 72, 315, 111, 244, 8, 53]
const groupColor = (index: number) =>
  index < 0
    ? 'var(--muted-foreground)'
    : `oklch(${index < colorHues.length ? '55%' : '45%'} 0.16 ${(colorHues[index % colorHues.length] + Math.floor(index / colorHues.length) * 17) % 360})`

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
  const [filters, setFilters] = useState({
    faculty: '',
    offering: '',
    section: '',
    room: '',
    type: '',
  })
  const [colorBy, setColorBy] = useState('type')
  const [colorGroup, setColorGroup] = useState<string | null>(null)
  const [version, setVersion] = useState('')
  const [showHours, setShowHours] = useState(false)
  const [detail, setDetail] = useState<string>()
  const setFilter = (key: keyof typeof filters, value: string) => {
    setFilters((current) => ({ ...current, [key]: value }))
    setDetail(undefined)
  }

  const query = useQuery({
    queryKey: ['workload-calendar', termId, personal, version],
    queryFn: async ({ signal }) =>
      (
        await api.get<Calendar>(`/academic-terms/${termId}/workload-calendar`, {
          signal,
          params: {
            view: personal ? 'faculty' : 'all',
            personal: personal ? 1 : undefined,
            version: version || undefined,
          },
        })
      ).data,
  })
  return (
    <QueryContent query={query} loadingLabel="Loading workload calendar">
      {(data) => {
        const faculty =
          data.research_faculty ?? (data.faculty ? [data.faculty] : [])
        const selectedFaculty =
          data.faculty ??
          faculty.find(
            (member) => String(member.faculty_id) === filters.faculty,
          )
        const entries = data.entries
        const research = faculty.flatMap((member) =>
          (member.research?.activities ?? []).map((activity) => ({
            member,
            activity,
          })),
        )
        const options = (
          pairs: [string | number | null | undefined, string | undefined][],
        ): FilterOption[] =>
          [
            ...new Map(
              pairs.flatMap(([id, label]) =>
                id && label ? [[String(id), label] as const] : [],
              ),
            ).entries(),
          ]
            .map(([value, label]) => ({ value, label }))
            .sort((a, b) => a.label.localeCompare(b.label))
        const categories = {
          faculty: options([
            ...entries.map((e): [number, string | undefined] => [
              e.faculty_id,
              e.faculty?.name,
            ]),
            ...faculty.map((f): [number, string] => [
              f.faculty_id,
              f.faculty_name,
            ]),
          ]),
          offering: options(
            entries.map((e) => [
              e.course_offering_id,
              e.course_offering
                ? [
                    e.course_offering.course?.course_code,
                    e.course_offering.college_section?.label,
                  ]
                    .filter(Boolean)
                    .join(' · ')
                : undefined,
            ]),
          ),
          section: options(
            entries.map((e) => [
              e.course_offering?.college_section_id,
              e.course_offering?.college_section?.label,
            ]),
          ),
          room: options(entries.map((e) => [e.room_id, e.room?.name])),
          type: options([
            ...entries.map((e): [string | undefined, string | undefined] => [
              e.workload_type?.type.toLowerCase(),
              e.workload_type?.type,
            ]),
            ...(research.length
              ? [['research', 'Research'] as [string, string]]
              : []),
          ]),
        }
        const matches = (filter: string, value: unknown) =>
          !filter || filter === String(value ?? '')
        const visibleResearch = research.filter(
          ({ member }) =>
            matches(filters.faculty, member.faculty_id) &&
            matches(filters.type, 'research') &&
            !filters.offering &&
            !filters.section &&
            !filters.room,
        )
        const matchingEvents: Event[] = entries
          .filter(
            (entry) =>
              matches(filters.faculty, entry.faculty_id) &&
              matches(filters.offering, entry.course_offering_id) &&
              matches(
                filters.section,
                entry.course_offering?.college_section_id,
              ) &&
              matches(filters.room, entry.room_id) &&
              matches(filters.type, entry.workload_type?.type.toLowerCase()),
          )
          .map((entry) => ({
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
              entry.workload_type?.type,
              entry.faculty?.name,
              entry.course_offering?.college_section?.label,
              entry.room?.name ?? (entry.is_on_site ? 'On site' : 'Remote'),
              entry.is_locked ? 'Locked' : '',
            ]
              .filter(Boolean)
              .join(' · '),
          }))
        for (const { member, activity } of visibleResearch) {
          activity.blocks.forEach((block, index) =>
            matchingEvents.push({
              id: `research-${activity.id}-${index}`,
              activity: activity.id,
              faculty: String(member.faculty_id),
              title: activity.title,
              detail: `Research · ${member.faculty_name}`,
              day: block.day,
              start: block.time_start,
              end: block.time_end,
            }),
          )
        }

        const groups: Record<string, FilterOption[]> = {
          ...categories,
          course: options(
            entries.map((entry) => [
              entry.course_id ?? entry.course_offering?.course?.course_code,
              entry.course_offering?.course?.course_code ??
                entry.course?.course_code,
            ]),
          ),
        }
        const groupOptions = groups[colorBy] ?? []
        const groupsById = new Map(
          groupOptions.map((option, index) => [
            option.value,
            { label: option.label, color: groupColor(index) },
          ]),
        )
        const groupFor = (
          event: Pick<Event, 'entry' | 'activity' | 'faculty'>,
        ) => {
          const entry = event.entry
          const keys: Record<string, string | number | null | undefined> = {
            type:
              entry?.workload_type?.type.toLowerCase() ??
              (event.activity ? 'research' : undefined),
            faculty: entry?.faculty_id ?? event.faculty,
            course:
              entry?.course_id ?? entry?.course_offering?.course?.course_code,
            offering: entry?.course_offering_id,
            section: entry?.course_offering?.college_section_id,
            room: entry?.room_id,
          }
          return String(keys[colorBy] ?? '')
        }
        const groupStyle = (event: Event) =>
          groupsById.get(groupFor(event)) ?? {
            label: 'Unassigned',
            color: groupColor(-1),
          }
        const legend = [
          ...new Map(
            matchingEvents.map((event) => [
              groupFor(event),
              { id: groupFor(event), ...groupStyle(event) },
            ]),
          ).values(),
        ].sort((a, b) => a.label.localeCompare(b.label))
        const events =
          colorGroup === null
            ? matchingEvents
            : matchingEvents.filter((event) => groupFor(event) === colorGroup)

        events.sort((a, b) => minute(a.start) - minute(b.start))
        const days = scheduleDays.filter(
          (day, i) => i < 5 || events.some((e) => e.day === day),
        )
        const columns = days.map((day) => {
          const lanes: number[] = []
          const placements = events
            .filter((event) => event.day === day)
            .map((event) => {
              const start = minute(event.start)
              const next = lanes.findIndex((end) => end <= start)
              const lane = next === -1 ? lanes.length : next
              lanes[lane] = minute(event.end)
              return { event, lane, start, end: lanes[lane] }
            })
          return { day, lanes, placements }
        })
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
            faculty: filters.faculty || undefined,
            section: filters.section || undefined,
            offering: filters.offering || undefined,
            room: filters.room || undefined,
          })
        const entryButton = (e: Event) => (
          <button
            type="button"
            onClick={() => setDetail(e.id)}
            className="h-full w-full overflow-hidden rounded border border-l-4 bg-secondary px-1 text-left text-xs focus-visible:outline-2"
            style={{
              borderLeftColor: groupStyle(e).color,
              backgroundColor: `color-mix(in oklab, ${groupStyle(e).color} 13%, var(--card))`,
            }}
            aria-label={[e.title, e.detail, e.day, e.start, e.end].join(' ')}
          >
            <strong>{e.title}</strong>
            <br />
            {e.start.slice(0, 5)}–{e.end.slice(0, 5)} · {e.detail}
          </button>
        )
        return (
          <section className="workload-panel space-y-4 p-4 sm:p-5">
            <div className="flex flex-wrap items-end gap-3">
              {(
                [
                  ['faculty', 'Faculty'],
                  ['offering', 'Course offering'],
                  ['section', 'Section'],
                  ['room', 'Room'],
                  ['type', 'Workload type'],
                ] as const
              )
                .filter(([key]) => !personal || key !== 'faculty')
                .map(([key, label]) => (
                  <SearchFilter
                    key={key}
                    label={label}
                    value={filters[key]}
                    options={categories[key]}
                    onChange={(value) => setFilter(key, value)}
                  />
                ))}
              {(Object.values(filters).some(Boolean) ||
                colorGroup !== null) && (
                <Button
                  variant="ghost"
                  onClick={() => {
                    setColorGroup(null)
                    setFilters({
                      faculty: '',
                      offering: '',
                      section: '',
                      room: '',
                      type: '',
                    })
                    setDetail(undefined)
                  }}
                >
                  Clear filters
                </Button>
              )}
              {data.versions.length > 0 && (
                <SearchFilter
                  label="Workload version"
                  value={String(data.version?.id ?? '')}
                  placeholder="Latest version"
                  options={data.versions.map((v) => ({
                    value: String(v.id),
                    label: `v${v.version} · ${v.status}`,
                  }))}
                  onChange={(value) => {
                    const selected = value
                      ? data.versions.find((v) => String(v.id) === value)
                      : data.versions[0]
                    onVersionChange(selected?.status === 'draft')
                    setVersion(value)
                    setColorGroup(null)
                    setFilters({
                      faculty: '',
                      offering: '',
                      section: '',
                      room: '',
                      type: '',
                    })
                    setDetail(undefined)
                  }}
                />
              )}

              <SearchFilter
                label="Color by"
                value={colorBy}
                options={colorOptions.filter(
                  (option) => !personal || option.value !== 'faculty',
                )}
                onChange={(value) => {
                  if (value) {
                    setColorBy(value)
                    setColorGroup(null)
                    setDetail(undefined)
                  }
                }}
                clearable={false}
              />
              {canAdd && data.live && (
                <Button onClick={() => add('mon', 450)}>
                  Add workload entry
                </Button>
              )}
            </div>
            {legend.length > 0 && (
              <ul
                aria-label="Workload color legend"
                className="flex max-h-28 flex-wrap gap-x-4 gap-y-1 overflow-y-auto text-sm"
              >
                {legend.map(({ id, label, color }) => (
                  <li key={id}>
                    <button
                      type="button"
                      aria-pressed={colorGroup === id}
                      className="flex items-center gap-2 rounded border border-transparent px-2 py-1 hover:bg-muted aria-pressed:border-primary aria-pressed:bg-muted"
                      onClick={() => {
                        setColorGroup((current) => (current === id ? null : id))
                        setDetail(undefined)
                      }}
                    >
                      <span
                        aria-hidden
                        className="size-3 rounded-sm"
                        style={{ backgroundColor: color }}
                      />
                      {label}
                    </button>
                  </li>
                ))}
              </ul>
            )}
            {selectedFaculty && (
              <div className="flex flex-wrap gap-4 text-sm">
                {(['teaching', 'research'] as const).map((k) => {
                  const a = selectedFaculty[`${k}_assessment`]
                  return (
                    <span key={k} className="capitalize">
                      {k}:{' '}
                      {a
                        ? `${a.actual} / ${a.limit} ${selectedFaculty.policy?.[`${k}_unit`] ?? ''} · ${a.status === 'exceeded' ? 'over limit by ' + a.excess : a.status === 'at_limit' ? 'at limit' : 'below limit'}`
                        : 'Unconfigured'}
                    </span>
                  )
                })}
              </div>
            )}
            {!events.length && <p>No activities for this selection.</p>}
            <div className="hidden overflow-x-auto border border-[var(--line-strong)] md:block">
              <div
                className="grid min-w-[980px]"
                style={{
                  gridTemplateColumns: [
                    '4rem',
                    ...columns.map(
                      ({ lanes }) =>
                        `minmax(${Math.max(1, lanes.length) * 130}px, 1fr)`,
                    ),
                  ].join(' '),
                }}
              >
                <span className="border-b bg-muted p-2 text-xs font-semibold uppercase">
                  Time
                </span>
                {days.map((day) => (
                  <strong
                    className="border-b border-l bg-secondary p-2 text-center font-mono text-xs uppercase"
                    key={day}
                  >
                    {day}
                  </strong>
                ))}
                <div>
                  {times.map((t) => (
                    <div
                      key={t}
                      className="h-10 bg-muted px-2 pt-1 font-mono text-xs tabular-nums"
                    >
                      {clock(t)}
                    </div>
                  ))}
                </div>
                {columns.map(({ day, lanes, placements }) => {
                  return (
                    <div key={day} className="relative border-l">
                      {times.map((time) => (
                        <button
                          type="button"
                          key={time}
                          disabled={!canAdd || !data.live}
                          aria-label={`Add workload entry ${day} ${clock(time)}`}
                          className="block h-10 w-full border-t hover:bg-accent/50"
                          onClick={() => add(day, time)}
                        />
                      ))}
                      {placements.map(({ event, lane, start, end }) => (
                        <div
                          key={event.id}
                          className="absolute"
                          style={{
                            left: `${(lane * 100) / lanes.length}%`,
                            width: `${100 / lanes.length}%`,
                            top: ((start - from) * 40) / 30,
                            height: ((end - start) * 40) / 30,
                          }}
                        >
                          {entryButton(event)}
                        </div>
                      ))}
                    </div>
                  )
                })}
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
            <details
              className="border bg-card p-3"
              open={showHours}
              onToggle={(event) => setShowHours(event.currentTarget.open)}
            >
              <summary className="cursor-pointer font-semibold">
                Weekly hours by workload type
              </summary>
              {showHours && (
                <WeeklyWorkloadChart
                  blocks={events.map((entry) => ({
                    day: entry.day,
                    type: entry.activity
                      ? 'research'
                      : (entry.entry?.workload_type?.type.toLowerCase() ??
                        'other'),
                    minutes: minute(entry.end) - minute(entry.start),
                  }))}
                />
              )}
            </details>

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
                {data.live &&
                  canResearch &&
                  selected.activity &&
                  selected.faculty && (
                    <Button
                      onClick={() =>
                        onResearch(selected.faculty!, selected.activity!)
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
            {visibleResearch
              .filter(
                ({ activity, member }) =>
                  !activity.blocks.length &&
                  (colorGroup === null ||
                    groupFor({
                      activity: activity.id,
                      faculty: String(member.faculty_id),
                    }) === colorGroup),
              )
              .map(({ activity, member }) => (
                <p key={activity.id}>
                  {activity.title} · {member.faculty_name} · Research without a
                  time block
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
