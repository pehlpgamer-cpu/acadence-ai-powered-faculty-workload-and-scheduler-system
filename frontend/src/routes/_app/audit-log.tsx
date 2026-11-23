import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { AuditLogTable } from '#/components/audit/AuditLogTable'
import { FilterSelect } from '#/components/common/FilterSelect'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { PagedListCard } from '#/components/common/PagedListCard'
import { useCan } from '#/hooks/use-auth'
import { auditActionOptions, auditLogsQueryOptions } from '#/lib/audit-logs'
import { Abilities } from '#/lib/auth'

export const Route = createFileRoute('/_app/audit-log')({
  staticData: { title: 'Audit Log' },
  component: AuditLogPage,
})

function AuditLogPage() {
  const canView = useCan(Abilities.AUDIT_LOGS_INDEX)
  if (!canView) return <FormAlert message="You do not have permission to view the audit log." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Audit Log"
        description="Sign-ins, workload-policy changes, workload edits, generation, publication and exports."
      />
      <AuditLogList />
    </div>
  )
}

function AuditLogList() {
  const [page, setPage] = useState(1)
  const [action, setAction] = useState('')
  const logs = useQuery(auditLogsQueryOptions({ page, action }))

  return (
    <PagedListCard
      query={logs}
      noun="entries"
      onPageChange={setPage}
      toolbar={
        <FilterSelect
          label="Action"
          value={action}
          allLabel="All actions"
          options={auditActionOptions}
          onValueChange={(value) => {
            setAction(value)
            setPage(1)
          }}
        />
      }
    >
      {(rows) => <AuditLogTable rows={rows} />}
    </PagedListCard>
  )
}
