import { useState } from 'react'
import { ResponsiveBar } from '@nivo/bar'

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
const statuses = ['normal', 'at_limit', 'exceeded', 'unconfigured']
const labels: Record<string, string> = {
  normal: 'Below limit',
  at_limit: 'At limit',
  exceeded: 'Above limit',
  unconfigured: 'Unconfigured',
}
const colors = ['#9dd9a4', '#5fb39a', '#25624f', '#84948c']
const theme = {
  text: { fill: 'var(--foreground)' },
  axis: { ticks: { text: { fill: 'var(--foreground)' } } },
  tooltip: {
    container: { background: 'var(--card)', color: 'var(--foreground)' },
  },
}
export function CapacityCharts({
  members,
  counts,
}: {
  members: CapacityMember[]
  counts?: Counts
}) {
  const [kind, setKind] = useState<Kind>('teaching'),
    [status, setStatus] = useState('')
  const filtered = members.filter(
    (m) => !status || (m[kind]?.status ?? 'unconfigured') === status,
  )
  const units = [
    ...new Set(
      filtered
        .filter((m) => m[kind])
        .map((m) => m[`${kind}_unit`] ?? 'credits'),
    ),
  ]
  return (
    <section className="col-span-full space-y-4 rounded-lg border bg-card p-4">
      <h2 className="font-semibold">Faculty workload capacity</h2>
      {counts && (
        <div style={{ height: 160 }}>
          <ResponsiveBar
            theme={theme}
            layout="horizontal"
            indexBy="kind"
            keys={statuses}
            colors={colors}
            margin={{ left: 80, bottom: 30, right: 20, top: 10 }}
            data={(['teaching', 'research'] as const).map((k) => ({
              kind: k,
              ...Object.fromEntries(
                statuses.map((s) => [s, counts[k][s] ?? 0]),
              ),
            }))}
            onClick={(bar) => {
              setKind(bar.indexValue as Kind)
              setStatus(String(bar.id))
            }}
            enableLabel={false}
            ariaLabel="Faculty counts by workload status"
          />
        </div>
      )}
      {counts && (
        <table className="text-sm">
          <caption>Faculty counts</caption>
          <thead>
            <tr>
              <th>Workload</th>
              {statuses.map((s) => (
                <th className="px-2" key={s}>
                  {labels[s]}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {(['teaching', 'research'] as const).map((k) => (
              <tr key={k}>
                <th>{k}</th>
                {statuses.map((s) => (
                  <td key={s} className="text-center">
                    <button
                      type="button"
                      aria-label={k + ' ' + labels[s]}
                      onClick={() => {
                        setKind(k)
                        setStatus(s)
                      }}
                    >
                      {counts[k][s] ?? 0}
                    </button>
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      )}
      <div className="flex flex-wrap gap-4">
        <label>
          Workload{' '}
          <select
            value={kind}
            onChange={(e) => setKind(e.target.value as Kind)}
          >
            <option value="teaching">Teaching</option>
            <option value="research">Research</option>
          </select>
        </label>
        <label>
          Status{' '}
          <select value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">All</option>
            {statuses.map((s) => (
              <option key={s} value={s}>
                {labels[s]}
              </option>
            ))}
          </select>
        </label>
      </div>
      {units.map((unit) => {
        const rows = filtered
          .filter((m) => m[kind] && (m[`${kind}_unit`] ?? 'credits') === unit)
          .map((m) => ({
            faculty: String(m.id),
            name: m.name,
            difference: Number(
              (Number(m[kind]!.actual) - Number(m[kind]!.limit)).toFixed(2),
            ),
          }))
        const bound = Math.max(1, ...rows.map((r) => Math.abs(r.difference)))
        return (
          <div key={unit}>
            <h3>Actual minus limit ({unit})</h3>
            <div style={{ height: Math.max(130, rows.length * 34 + 50) }}>
              <ResponsiveBar
                layout="horizontal"
                theme={theme}
                data={rows}
                keys={['difference']}
                indexBy="faculty"
                colors={({ data }) =>
                  data.difference > 0 ? colors[2] : colors[0]
                }
                valueScale={{ type: 'linear', min: -bound, max: bound }}
                enableLabel={false}
                axisLeft={{
                  format: (id) =>
                    rows.find((r) => r.faculty === id)?.name ?? id,
                }}
                margin={{ left: 130, bottom: 35, top: 5, right: 25 }}
                markers={[
                  {
                    axis: 'x',
                    value: 0,
                    lineStyle: { stroke: 'var(--foreground)' },
                  },
                ]}
              />
            </div>
          </div>
        )
      })}
      <div className="overflow-x-auto">
        <table className="w-full text-left text-sm">
          <thead>
            <tr>
              {['Faculty', 'Actual', 'Limit', 'Capacity'].map((h) => (
                <th key={h}>{h}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {filtered.map((m) => {
              const a = m[kind],
                unit = m[`${kind}_unit`],
                delta = a ? Number(a.actual) - Number(a.limit) : 0
              return (
                <tr key={m.id}>
                  <th>{m.name}</th>
                  <td>
                    {a?.actual ?? '—'} {unit}
                  </td>
                  <td>
                    {a?.limit ?? '—'} {unit}
                  </td>
                  <td>
                    {a
                      ? delta === 0
                        ? 'At limit'
                        : Math.abs(delta).toFixed(2) +
                          ' ' +
                          unit +
                          (delta > 0 ? ' over limit' : ' remaining')
                      : 'Unconfigured'}
                  </td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>
      {!filtered.length && <p>No faculty match this selection.</p>}
    </section>
  )
}
