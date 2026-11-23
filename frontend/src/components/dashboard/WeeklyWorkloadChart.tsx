import { ResponsiveBar } from '@nivo/bar'
import { scheduleDays, type ScheduleDay } from '#/lib/workload-schedules'
import { formatMinutes } from '#/lib/duration'
import { chartColors, chartTheme } from './chart-theme'

type Block = { day: ScheduleDay; type: string; minutes: number }
// Prefix series keys so a custom workload type cannot overwrite the weekday field.
const seriesKey = (type: string) => 'type:' + type

export function WeeklyWorkloadChart({ blocks }: { blocks: Block[] }) {
  const types = Array.from(new Set(blocks.map((block) => block.type))).sort()
  const data = scheduleDays
    .filter(
      (day, index) => index < 5 || blocks.some((block) => block.day === day),
    )
    .map((day) => {
      const totals = Object.fromEntries(
        types.map((type) => [seriesKey(type), 0]),
      )
      for (const block of blocks)
        if (block.day === day) totals[seriesKey(block.type)] += block.minutes
      return { day: day.slice(0, 1).toUpperCase() + day.slice(1), ...totals }
    })
  return (
    <div className="mt-3 space-y-3">
      {!blocks.length ? (
        <p className="text-sm text-muted-foreground">
          No timed workload matches the calendar filters.
        </p>
      ) : (
        <>
          <p className="text-sm text-muted-foreground">
            Total time across the visible entries, including simultaneous
            workloads.
          </p>
          <div className="h-[230px] min-w-0 overflow-hidden">
            <ResponsiveBar
              animate={false}
              data={data}
              keys={types.map(seriesKey)}
              indexBy="day"
              tooltipLabel={({ id, indexValue }) =>
                String(indexValue) + ' · ' + String(id).slice(5)
              }
              theme={chartTheme}
              colors={(bar) =>
                chartColors[
                  types.indexOf(String(bar.id).slice(5)) % chartColors.length
                ]
              }
              borderColor="var(--chart-edge)"
              borderWidth={1}
              margin={{ top: 12, right: 10, bottom: 36, left: 58 }}
              padding={0.35}
              enableLabel={false}
              axisLeft={{
                tickValues: 4,
                format: (value: number) => formatMinutes(Math.round(value)),
              }}
              valueFormat={formatMinutes}
              role="img"
              ariaLabel="Visible weekly workload duration by day and type"
            />
          </div>
          <ul className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
            {types.map((type, index) => (
              <li key={type} className="flex items-center gap-2 capitalize">
                <span
                  aria-hidden
                  className="size-3 border border-[var(--chart-edge)]"
                  style={{
                    backgroundColor: chartColors[index % chartColors.length],
                  }}
                />
                {type}
              </li>
            ))}
          </ul>
          <details className="text-sm">
            <summary className="cursor-pointer font-medium">
              View exact durations
            </summary>
            <div className="mt-2 overflow-x-auto">
              <table className="data-table w-full text-left">
                <thead>
                  <tr>
                    <th scope="col">Day</th>
                    {types.map((type) => (
                      <th scope="col" className="capitalize" key={type}>
                        {type}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody className="divide-y">
                  {data.map((day) => (
                    <tr key={String(day.day)}>
                      <th scope="row">{day.day}</th>
                      {types.map((type) => (
                        <td key={type}>
                          {formatMinutes(
                            Number(
                              day[seriesKey(type) as keyof typeof day] ?? 0,
                            ),
                          )}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </details>
        </>
      )}
    </div>
  )
}
