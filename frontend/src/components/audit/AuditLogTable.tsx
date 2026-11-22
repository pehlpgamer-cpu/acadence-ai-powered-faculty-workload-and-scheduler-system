import { DataTable, type Column } from '#/components/common/DataTable'
import { Badge } from '#/components/ui/badge'
import { actionLabel, changeLines, type AuditLogEntry } from '#/lib/audit-logs'

const dateTime = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' })

const columns: Column<AuditLogEntry>[] = [
  {
    key: 'when',
    header: 'When',
    className: 'whitespace-nowrap',
    cell: (row) => dateTime.format(new Date(row.created_at)),
  },
  {
    key: 'action',
    header: 'Action',
    cell: (row) => (
      <Badge variant={row.action.endsWith('_failed') || row.action.endsWith('_throttled') ? 'destructive' : 'secondary'}>
        {actionLabel(row.action)}
      </Badge>
    ),
  },
  { key: 'actor', header: 'By', cell: (row) => row.actor_name ?? (row.actor_id ? `User #${row.actor_id}` : 'System / guest') },
  {
    key: 'details',
    header: 'Details',
    cell: (row) => {
      const lines = [
        ...changeLines(row),
        ...Object.entries(row.context ?? {})
          .filter(([key]) => key !== 'user_agent')
          .map(([key, value]) => `${key}: ${Array.isArray(value) ? value.length : String(value)}`),
      ]
      return lines.length ? (
        <ul className="space-y-0.5 text-xs text-muted-foreground">
          {lines.slice(0, 6).map((line) => <li key={line}>{line}</li>)}
          {lines.length > 6 && <li>…</li>}
        </ul>
      ) : (
        <span className="text-muted-foreground">—</span>
      )
    },
  },
  { key: 'ip', header: 'IP', className: 'whitespace-nowrap text-muted-foreground', cell: (row) => row.ip_address ?? '—' },
]

/** Read-only audit trail; secrets never reach this table (redacted by the API). */
export function AuditLogTable({ rows }: { rows: AuditLogEntry[] }) {
  return <DataTable columns={columns} rows={rows} rowKey={(row) => String(row.id)} emptyMessage="No audit entries match." />
}
