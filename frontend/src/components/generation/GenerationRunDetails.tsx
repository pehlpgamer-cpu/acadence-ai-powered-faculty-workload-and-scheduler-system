import { ResponsiveBar } from '@nivo/bar'
import { chartColors, chartTheme } from '#/components/dashboard/chart-theme'
import { useEffect, useState } from 'react'
import { Badge } from '#/components/ui/badge'
import { FormAlert } from '#/components/common/FormAlert'
import { formatMinutes } from '#/lib/duration'

export type RunStatus = 'queued' | 'running' | 'completed' | 'failed'
type Metric =
  | 'offerings'
  | 'faculty'
  | 'rooms'
  | 'retained_entries'
  | 'research_blocks'
  | 'required_minutes'
  | 'proposed_teaching'
  | 'proposed_research'
  | 'proposed_workload'
  | 'unresolved'
type RunEvent = {
  stage:
    | 'queued'
    | 'preparing'
    | 'inputs_checked'
    | 'planning'
  | 'requesting'
    | 'validating'
    | 'rejected'
    | 'completed'
    | 'failed'
  message: string
  at: string
  attempt?: number | null
  details?: string[]
  counts?: Partial<Record<Metric, number>>
}
type Statistics = {
  offerings_checked: number
  required_minutes: number
  placed_minutes: number
  generated_teaching: number
  retained_entries: number
  placed_workload?: number
  placed_research: number
  retained_research: number
  faculty_over_limit: number
}
export type RunDetails = {
  status: RunStatus
  created_at?: string
  updated_at?: string
  activity?: RunEvent[]
  result?: { statistics?: Statistics } | null
  error: string | null
}

const stages: Record<RunEvent['stage'], string> = {
  queued: 'Waiting for queue worker',
  preparing: 'Checking inputs',
  inputs_checked: 'Input checks',
  planning: 'Planning workload placements',
  requesting: 'Waiting for provider',
  validating: 'Validating workload',
  rejected: 'Attempt rejected',
  completed: 'Draft saved',
  failed: 'Run failed',
}

const metricLabels: Record<Metric, string> = {
  offerings: 'Offerings',
  faculty: 'Faculty pool',
  rooms: 'Room pool',
  retained_entries: 'Workload entries to retain',
  research_blocks: 'Existing research blocks',
  required_minutes: 'Required weekly contact time',
  proposed_teaching: 'Proposed teaching entries',
  proposed_research: 'Proposed research blocks',
  proposed_workload: 'Other workload placements',
  unresolved: 'Provider-reported issues',
}

function date(value?: string) {
  if (!value) return undefined
  const parsed = new Date(
    /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(value)
      ? value.replace(' ', 'T') + 'Z'
      : value,
  )
  return Number.isNaN(parsed.getTime()) ? undefined : parsed
}

function duration(seconds: number) {
  return seconds < 60
    ? `${seconds}s`
    : `${Math.floor(seconds / 60)}m ${seconds % 60}s`
}

function MetricGrid({ values }: { values: [string, string | number][] }) {
  return (
    <dl className="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
      {values.map(([label, value]) => (
        <div key={label} className="border bg-muted px-3 py-2.5">
          <dt className="text-sm text-muted-foreground">{label}</dt>
          <dd className="font-mono text-lg font-bold tabular-nums">{value}</dd>
        </div>
      ))}
    </dl>
  )
}

export function GenerationRunDetails({
  run,
  provider,
}: {
  run: RunDetails
  provider: string
}) {
  const active = run.status === 'queued' || run.status === 'running'
  const [now, setNow] = useState(Date.now)
  useEffect(() => {
    if (!active) return
    const timer = window.setInterval(() => setNow(Date.now()), 1000)
    return () => window.clearInterval(timer)
  }, [active])

  const activity = run.activity ?? []
  const current = activity.at(-1)
  const start = date(activity[0]?.at ?? run.created_at)
  const end = active ? now : date(current?.at ?? run.updated_at)?.getTime()
  const elapsed =
    start && end !== undefined
      ? Math.max(0, Math.floor((end - start.getTime()) / 1000))
      : undefined
  const stats = run.result?.statistics
  const input = activity.find(
    (event) => event.stage === 'inputs_checked',
  )?.counts
  const stage = current
    ? stages[current.stage]
    : run.status === 'queued'
      ? stages.queued
      : run.status === 'running'
        ? 'Worker processing run'
        : run.status === 'completed'
          ? stages.completed
          : stages.failed

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-baseline gap-x-4 gap-y-1 border border-[var(--line-strong)] bg-secondary px-3 py-2.5">
        <div role="status" className="flex flex-wrap items-center gap-2">
          <Badge
            variant={run.status === 'failed' ? 'destructive' : 'secondary'}
            className="capitalize"
          >
            {run.status}
          </Badge>
          <span>
            {stage}
            {current?.attempt && active
              ? ` · Attempt ${current.attempt}`
              : ''}
          </span>
        </div>
        <span className="text-sm text-muted-foreground">{provider}</span>
        {elapsed !== undefined && (
          <span className="text-sm text-muted-foreground tabular-nums">
            Elapsed {duration(elapsed)}
          </span>
        )}
      </div>
      {run.status === 'queued' && elapsed !== undefined && elapsed >= 20 && (
        <p className="text-sm text-muted-foreground">
          A worker has not picked up this run yet. Check that the Laravel queue
          worker is running.
        </p>
      )}
      {run.error && <FormAlert message={run.error} />}
      {stats && (
        <section aria-label="Validation and statistics" className="space-y-2">
          <h3 className="font-semibold">Validation and statistics</h3>
          <p className="text-sm">
            No blocking conflicts at save time. Contact time matched for every
            offering in scope.
          </p>
          <MetricGrid
            values={[
              ['Offerings checked', stats.offerings_checked],
              [
                'Weekly contact time',
                `${formatMinutes(stats.placed_minutes)} / ${formatMinutes(stats.required_minutes)}`,
              ],
              ['Teaching entries generated', stats.generated_teaching],
              ['Existing workload entries kept', stats.retained_entries],
              ...(stats.placed_workload ? [['Other workload entries placed', stats.placed_workload] as [string, number]] : []),
              ['Research blocks placed', stats.placed_research],
              ['Research blocks kept', stats.retained_research],
              ['Faculty above workload limits', stats.faculty_over_limit],
            ]}
          />
          {stats.generated_teaching +
            (stats.placed_workload ?? 0) +
            stats.retained_entries +
            stats.placed_research +
            stats.retained_research >
            0 && (
            <div className="space-y-2 border bg-card p-3">
              <h4 className="text-sm font-semibold">Draft composition</h4>
              <div className="h-32 overflow-hidden">
                <ResponsiveBar
                  animate={false}
                  layout="horizontal"
                  data={[
                    {
                      group: 'Workload entries',
                      Generated: stats.generated_teaching + (stats.placed_workload ?? 0),
                      Kept: stats.retained_entries,
                    },
                    {
                      group: 'Research blocks',
                      Generated: stats.placed_research,
                      Kept: stats.retained_research,
                    },
                  ]}
                  keys={['Generated', 'Kept']}
                  indexBy="group"
                  colors={(bar) =>
                    bar.id === 'Generated' ? chartColors[1] : chartColors[0]
                  }
                  theme={chartTheme}
                  borderColor="var(--chart-edge)"
                  borderWidth={1}
                  margin={{ top: 4, right: 20, bottom: 26, left: 112 }}
                  enableGridY={false}
                  enableLabel={false}
                  padding={0.4}
                  axisBottom={{
                    tickValues: 4,
                    format: (value: number) =>
                      Number.isInteger(value) ? String(value) : '',
                  }}
                  role="img"
                  ariaLabel="Generated and retained workload across the validated draft"
                />
              </div>
              <ul className="flex flex-wrap gap-4 text-sm">
                <li className="flex items-center gap-2">
                  <span
                    aria-hidden
                    className="size-3 border border-[var(--chart-edge)] bg-chart-2"
                  />
                  Generated or placed
                </li>
                <li className="flex items-center gap-2">
                  <span
                    aria-hidden
                    className="size-3 border border-[var(--chart-edge)] bg-chart-1"
                  />
                  Kept
                </li>
              </ul>
            </div>
          )}
          {stats.faculty_over_limit > 0 && (
            <p className="text-sm text-muted-foreground">
              This earlier run contains over-limit workload. See faculty capacity
              for the affected faculty.
            </p>
          )}
        </section>
      )}
      {!stats && input && (
        <section aria-label="Run inputs" className="space-y-2">
          <h3 className="font-semibold">Run inputs</h3>
          <MetricGrid
            values={Object.entries(input).map(([key, value]) => [
              metricLabels[key as Metric],
              key === 'required_minutes' ? formatMinutes(value) : value,
            ])}
          />
        </section>
      )}
      <section aria-label="Generation activity" className="space-y-2">
        <h3 className="font-semibold">Activity log</h3>
        {activity.length ? (
          <ol className="max-h-96 divide-y overflow-y-auto rounded-md border">
            {[...activity].reverse().map((event, index) => (
              <li
                key={`${event.stage}-${index}`}
                className="space-y-1 p-3 text-sm"
              >
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                  <strong className="font-medium">{stages[event.stage]}</strong>
                  {event.attempt && (
                    <Badge variant="outline">Attempt {event.attempt}</Badge>
                  )}
                  <time
                    dateTime={event.at}
                    className="text-muted-foreground tabular-nums"
                  >
                    {date(event.at)?.toLocaleString()}
                  </time>
                </div>
                <p>{event.message}</p>
                {event.stage === 'validating' && event.counts && (
                  <p className="text-muted-foreground">
                    {Object.entries(event.counts)
                      .map(
                        ([key, value]) =>
                          `${metricLabels[key as Metric]}: ${value}`,
                      )
                      .join(' · ')}
                  </p>
                )}
                {!!event.details?.length && (
                  <ul className="list-disc space-y-1 break-words pl-5">
                    {event.details.map((detail, index) => (
                      <li key={index}>{detail}</li>
                    ))}
                  </ul>
                )}
              </li>
            ))}
          </ol>
        ) : (
          <p className="text-sm text-muted-foreground">
            No activity was recorded for this run.
          </p>
        )}
      </section>
    </div>
  )
}
