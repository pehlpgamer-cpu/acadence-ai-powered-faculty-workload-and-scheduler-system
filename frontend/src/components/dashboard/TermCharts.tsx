import { ResponsiveBar } from '@nivo/bar'
import { ResponsivePie } from '@nivo/pie'
import type { DashboardMetrics } from '#/lib/dashboard'
import { formatMinutes } from '#/lib/duration'
import { chartColors, chartTheme } from './chart-theme'

export function TermCharts({
  offerings,
}: {
  offerings: DashboardMetrics['offerings']
}) {
  const placed = offerings.scheduled_minutes
  const required = offerings.required_minutes
  const complete = offerings.fully_scheduled
  const remaining = Math.max(0, offerings.total - complete)
  return (
    <div className="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
      <section className="workload-panel min-w-0 space-y-2 p-4 sm:p-5">
        <h2 className="text-lg font-bold">Weekly contact time</h2>
        <p className="text-sm text-muted-foreground">
          Required and placed teaching time across course offerings.
        </p>
        {required || placed ? (
          <div className="h-44 overflow-hidden">
            <ResponsiveBar
              animate={false}
              layout="horizontal"
              data={[
                { label: 'Required', hours: required / 60 },
                { label: 'Placed', hours: placed / 60 },
              ]}
              keys={['hours']}
              indexBy="label"
              theme={chartTheme}
              colors={({ indexValue }) =>
                indexValue === 'Placed' ? chartColors[1] : chartColors[0]
              }
              borderWidth={1}
              borderColor="var(--chart-edge)"
              margin={{ top: 8, right: 35, bottom: 33, left: 73 }}
              padding={0.44}
              enableGridX
              gridXValues={4}
              enableGridY={false}
              axisBottom={{
                tickValues: 4,
                format: (value: number) =>
                  formatMinutes(Math.round(value * 60)),
              }}
              valueFormat={(hours) => formatMinutes(Math.round(hours * 60))}
              labelTextColor="var(--chart-edge)"
              labelSkipWidth={52}
              role="img"
              ariaLabel={`Weekly contact time. ${formatMinutes(placed)} placed, ${formatMinutes(required)} required.`}
            />
          </div>
        ) : (
          <p className="py-8 text-sm text-muted-foreground">
            Contact time will appear when this term has offerings.
          </p>
        )}
      </section>
      <section className="workload-panel min-w-0 space-y-2 p-4 sm:p-5">
        <h2 className="text-lg font-bold">Offering coverage</h2>
        {offerings.total > 0 ? (
          <>
            <div
              className="relative h-40"
              role="img"
              aria-label={`${complete} of ${offerings.total} offerings meet contact time.`}
            >
              <ResponsivePie
                animate={false}
                data={[
                  { id: 'Complete', value: complete, color: chartColors[1] },
                  { id: 'Remaining', value: remaining, color: chartColors[0] },
                ].filter((item) => item.value > 0)}
                colors={({ data }) => data.color}
                theme={chartTheme}
                innerRadius={0.66}
                padAngle={2}
                borderWidth={1}
                borderColor="var(--chart-edge)"
                margin={{ top: 6, right: 14, bottom: 6, left: 14 }}
                enableArcLabels={false}
                enableArcLinkLabels={false}
              />
              <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 grid place-items-center font-mono text-2xl font-bold tabular-nums"
              >
                {Math.round((complete / offerings.total) * 100)}%
              </div>
            </div>
            <ul className="flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm">
              <li className="flex items-center gap-2">
                <span
                  aria-hidden
                  className="size-3 border border-[var(--chart-edge)] bg-chart-2"
                />
                {complete} complete
              </li>
              <li className="flex items-center gap-2">
                <span
                  aria-hidden
                  className="size-3 border border-[var(--chart-edge)] bg-chart-1"
                />
                {remaining} remaining
              </li>
            </ul>
          </>
        ) : (
          <p className="py-8 text-sm text-muted-foreground">
            No offerings in this term.
          </p>
        )}
      </section>
    </div>
  )
}
