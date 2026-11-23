export const chartColors = [
  'var(--chart-1)',
  'var(--chart-2)',
  'var(--chart-3)',
  'var(--chart-4)',
  'var(--chart-5)',
]

export const chartTheme = {
  fontFamily: 'Geist Variable, sans-serif',
  fontSize: 12,
  text: { fill: 'var(--foreground)' },
  axis: {
    ticks: { text: { fill: 'var(--muted-foreground)', fontSize: 11 } },
    legend: { text: { fill: 'var(--foreground)' } },
    domain: { line: { stroke: 'var(--border)' } },
  },
  grid: { line: { stroke: 'var(--border)', strokeDasharray: '3 4' } },
  tooltip: {
    container: {
      background: 'var(--popover)',
      color: 'var(--popover-foreground)',
      border: '1px solid var(--line-strong)',
      boxShadow: '2px 2px 0 var(--ink-shadow)',
      borderRadius: 2,
    },
  },
}
