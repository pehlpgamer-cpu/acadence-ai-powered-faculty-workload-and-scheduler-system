import { useState } from 'react'
import { ResponsiveBar } from '@nivo/bar'
import { chartColors, chartTheme } from './chart-theme'

type Assessment = { actual: string; limit: string; status: string }
export type CapacityMember = {
  id: number
  name: string
  teaching?: Assessment | null
  research?: Assessment | null
  teaching_unit?: string | null
  research_unit?: string | null
}
type Kind = 'teaching' | 'research'
export type Counts = Record<Kind, Partial<Record<string, number>>>
const kinds: Kind[] = ['teaching', 'research']
const statusLabels: Record<string, string> = {
  normal: 'Below limit',
  at_limit: 'At limit',
  exceeded: 'Above limit',
  unconfigured: 'Unconfigured',
}
const statuses = Object.keys(statusLabels)
const statusColors = [
  chartColors[1],
  chartColors[0],
  chartColors[2],
  chartColors[4],
]
const controlClass =
  'mt-1 block h-9 w-full rounded-sm border border-[var(--line-strong)] bg-card px-2 text-sm'
const kindLabel = (value: Kind) =>
  value === 'teaching' ? 'Teaching' : 'Research'

export function CapacityCharts({
  members,
  counts,
}: {
  members: CapacityMember[]
  counts?: Counts
}) {
  const [kind, setKind] = useState<Kind>('teaching')
  const [status, setStatus] = useState('')
  const [view, setView] = useState('gap')
  const filtered = members.filter(
    (member) => !status || (member[kind]?.status ?? 'unconfigured') === status,
  )
  const units = [
    ...new Set(
      filtered
        .filter((member) => member[kind])
        .map((member) => member[`${kind}_unit`] ?? 'credits'),
    ),
  ]
  const compare = view === 'compare'
  const visibleCounts =
    counts && kinds.some((key) => statuses.some((item) => counts[key][item]))
  const selectStatus = (group: Kind, selected: string) => {
    setKind(group)
    setStatus((current) =>
      kind === group && current === selected ? '' : selected,
    )
  }

  return (
    <section className="workload-panel col-span-full min-w-0 space-y-5 p-4 sm:p-5">
      <div>
        <h2 className="text-lg font-bold">Faculty workload capacity</h2>
        <p className="text-sm text-muted-foreground">
          Compare assigned workload with the limits for each faculty
          designation.
        </p>
      </div>
      {visibleCounts && counts && (
        <div className="space-y-2 border-b pb-4">
          <h3 className="font-semibold">Faculty by workload status</h3>
          <div className="h-32 overflow-hidden">
            <ResponsiveBar
              animate={false}
              theme={chartTheme}
              layout="horizontal"
              indexBy="kind"
              keys={statuses}
              colors={(bar) => statusColors[statuses.indexOf(String(bar.id))]}
              borderWidth={1}
              borderColor="var(--chart-edge)"
              margin={{ left: 78, bottom: 26, right: 16, top: 4 }}
              padding={0.44}
              data={kinds.map((key) => ({
                kind: kindLabel(key),
                ...Object.fromEntries(
                  statuses.map((item) => [item, counts[key][item] ?? 0]),
                ),
              }))}
              onClick={(bar) =>
                selectStatus(
                  bar.indexValue === 'Research' ? 'research' : 'teaching',
                  String(bar.id),
                )
              }
              enableLabel={false}
              enableGridY={false}
              axisBottom={{
                tickValues: 4,
                format: (value: number) =>
                  Number.isInteger(value) ? String(value) : '',
              }}
              role="img"
              ariaLabel="Faculty counts grouped by teaching and research workload status"
            />
          </div>
          <div className="overflow-x-auto">
            <table className="data-table w-full text-left text-sm">
              <thead>
                <tr>
                  <th scope="col">Workload</th>
                  {statuses.map((item, index) => (
                    <th scope="col" key={item}>
                      <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span
                          aria-hidden
                          className="size-2.5 border border-[var(--chart-edge)]"
                          style={{ backgroundColor: statusColors[index] }}
                        />
                        {statusLabels[item]}
                      </span>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y">
                {kinds.map((group) => (
                  <tr key={group}>
                    <th scope="row">{kindLabel(group)}</th>
                    {statuses.map((item) => (
                      <td key={item}>
                        <button
                          type="button"
                          aria-label={`${kindLabel(group)} ${statusLabels[item]}`}
                          aria-pressed={group === kind && item === status}
                          className="min-w-9 rounded-sm border bg-card px-2 py-1 text-center font-mono hover:bg-accent aria-pressed:border-[var(--line-strong)] aria-pressed:bg-secondary"
                          onClick={() => selectStatus(group, item)}
                        >
                          {counts[group][item] ?? 0}
                        </button>
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
      <div className="grid gap-2.5 text-sm sm:grid-cols-3">
        <label className="font-medium">
          Workload
          <select
            className={controlClass}
            value={kind}
            onChange={(event) => setKind(event.target.value as Kind)}
          >
            {kinds.map((item) => (
              <option key={item} value={item}>
                {kindLabel(item)}
              </option>
            ))}
          </select>
        </label>
        <label className="font-medium">
          Status
          <select
            className={controlClass}
            value={status}
            onChange={(event) => setStatus(event.target.value)}
          >
            <option value="">All</option>
            {statuses.map((item) => (
              <option key={item} value={item}>
                {statusLabels[item]}
              </option>
            ))}
          </select>
        </label>
        <label className="font-medium">
          Chart view
          <select
            className={controlClass}
            value={view}
            onChange={(event) => setView(event.target.value)}
          >
            <option value="gap">Difference from limit</option>
            <option value="compare">Assigned vs limit</option>
          </select>
        </label>
      </div>
      {units.map((unit) => {
        const rows = filtered.flatMap((member) => {
          const value = member[kind]
          if (!value || (member[`${kind}_unit`] ?? 'credits') !== unit)
            return []
          return [
            {
              faculty: String(member.id),
              name: member.name,
              actual: Number(value.actual),
              limit: Number(value.limit),
              difference: Number(
                (Number(value.actual) - Number(value.limit)).toFixed(2),
              ),
            },
          ]
        })
        const bound = Math.max(
          1,
          ...rows.map((row) => Math.abs(row.difference)),
        )
        return (
          <div key={unit} className="min-w-0 space-y-2">
            <h3 className="font-semibold">
              {compare
                ? 'Assigned workload and limit'
                : 'Difference from limit'}{' '}
              ({unit})
            </h3>
            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
              {(compare
                ? [
                    [chartColors[1], 'Assigned'],
                    [chartColors[0], 'Limit'],
                  ]
                : [
                    [chartColors[1], 'Below limit'],
                    [chartColors[2], 'Above limit'],
                  ]
              ).map(([color, label]) => (
                <li key={label} className="flex items-center gap-2">
                  <span
                    aria-hidden
                    className="size-3 border border-[var(--chart-edge)]"
                    style={{ backgroundColor: color }}
                  />
                  {label}
                </li>
              ))}
            </ul>
            <div className="max-h-[456px] overflow-auto border">
              <div
                className="min-w-[360px]"
                style={{
                  height: Math.max(140, rows.length * (compare ? 48 : 35) + 44),
                }}
              >
                <ResponsiveBar
                  animate={false}
                  layout="horizontal"
                  theme={chartTheme}
                  data={rows}
                  keys={compare ? ['actual', 'limit'] : ['difference']}
                  groupMode={compare ? 'grouped' : 'stacked'}
                  indexBy="faculty"
                  colors={(bar) =>
                    compare
                      ? bar.id === 'actual'
                        ? chartColors[1]
                        : chartColors[0]
                      : bar.data.difference > 0
                        ? chartColors[2]
                        : chartColors[1]
                  }
                  borderWidth={1}
                  borderColor="var(--chart-edge)"
                  valueScale={{
                    type: 'linear',
                    min: compare ? 0 : -bound,
                    max: compare ? 'auto' : bound,
                  }}
                  enableLabel={false}
                  enableGridY={false}
                  enableGridX
                  axisLeft={{
                    format: (id) =>
                      rows.find((row) => row.faculty === id)?.name ?? id,
                  }}
                  axisBottom={{ tickValues: 5 }}
                  margin={{ left: 130, bottom: 35, top: 8, right: 22 }}
                  markers={
                    compare
                      ? []
                      : [
                          {
                            axis: 'x',
                            value: 0,
                            lineStyle: { stroke: 'var(--foreground)' },
                          },
                        ]
                  }
                  role="img"
                  ariaLabel={`${kindLabel(kind)} ${compare ? 'assigned and limit' : 'difference from limit'} in ${unit}`}
                />
              </div>
            </div>
          </div>
        )
      })}
      {filtered.length ? (
        <details className="border p-3">
          <summary className="cursor-pointer text-sm font-semibold">
            View faculty figures
          </summary>
          <div className="mt-2 overflow-x-auto">
            <table className="data-table w-full text-left text-sm">
              <thead>
                <tr>
                  {['Faculty', 'Actual', 'Limit', 'Capacity'].map((item) => (
                    <th scope="col" key={item}>
                      {item}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y">
                {filtered.map((member) => {
                  const value = member[kind]
                  const unit = member[`${kind}_unit`] ?? 'credits'
                  const delta = value
                    ? Number(
                        (Number(value.actual) - Number(value.limit)).toFixed(2),
                      )
                    : 0
                  return (
                    <tr key={member.id}>
                      <th scope="row">{member.name}</th>
                      <td>{value ? `${value.actual} ${unit}` : '—'}</td>
                      <td>{value ? `${value.limit} ${unit}` : '—'}</td>
                      <td>
                        {!value
                          ? 'Unconfigured'
                          : delta === 0
                            ? 'At limit'
                            : `${Math.abs(delta).toFixed(2)} ${unit} ${delta > 0 ? 'over limit' : 'remaining'}`}
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        </details>
      ) : (
        <p className="text-sm text-muted-foreground">
          No faculty match this selection.
        </p>
      )}
    </section>
  )
}
