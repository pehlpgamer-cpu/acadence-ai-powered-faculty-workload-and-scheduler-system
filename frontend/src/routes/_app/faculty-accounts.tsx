import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute, Link } from '@tanstack/react-router'
import { DataTable } from '#/components/common/DataTable'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { QueryContent } from '#/components/common/QueryContent'
import { SelectField } from '#/components/common/SelectField'
import { Button } from '#/components/ui/button'
import { Dialog, DialogContent, DialogTitle } from '#/components/ui/dialog'
import { Input } from '#/components/ui/input'
import { useCurrentUser } from '#/hooks/use-auth'
import { confirmAction } from '#/lib/alerts'
import { api, errorMessage, fieldErrors, type Page } from '#/lib/api'

export const Route = createFileRoute('/_app/faculty-accounts')({
  staticData: { title: 'Faculty Management' },
  component: FacultyAccounts,
})

type Faculty = {
  id: number
  public_id: string
  name: string
  email: string
  major?: string | null
  first_name?: string | null
  middle_name?: string | null
  last_name?: string | null
  birth_date?: string | null
  gender_id?: string | null
  workload_hours?: number
  overload_priority?: number
  approved_at?: string | null
  deleted_at: string | null
}

const directory = '/faculty-accounts'
const statuses = [
  { value: 'active', label: 'Active' },
  { value: 'archived', label: 'Archived' },
  { value: 'all', label: 'All accounts' },
]

function FacultyAccounts() {
  const { data: user } = useCurrentUser()
  const client = useQueryClient()
  const has = (ability: string) => user?.permissions.includes(ability) ?? false
  const canRead = has('users.index')
  const canUpdate = has('users.update')
  const canArchive = has('users.delete')
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('active')
  const [page, setPage] = useState(1)
  const [editing, setEditing] = useState<Faculty | null>()
  const rows = useQuery({
    queryKey: ['faculty-accounts', search, status, page],
    queryFn: async () => (await api.get<Page<Faculty>>(directory, { params: { q: search, status, page } })).data,
    enabled: canRead,
  })
  const refresh = async () => {
    await Promise.all(['faculty-accounts', 'faculty-designations', 'scheduling-inputs', 'generation-preflight', 'workload-calendar', 'dashboard']
      .map((key) => client.invalidateQueries({ queryKey: [key] })))
  }
  const lifecycle = useMutation({
    mutationFn: (member: Faculty) => member.deleted_at
      ? api.post(`${directory}/${member.public_id}/restore`)
      : api.delete(`${directory}/${member.public_id}`),
    onSuccess: async () => {
      if (page > 1 && rows.data?.data.length === 1) setPage(page - 1)
      await refresh()
    },
  })

  if (!canRead) return <FormAlert message="You do not have permission to view faculty accounts." />
  return (
    <>
      <PageHeader title="Faculty Management" />
      <div className="flex flex-wrap items-end gap-3">
        <form className="flex items-end gap-2" onSubmit={(event) => {
          event.preventDefault()
          setSearch(String(new FormData(event.currentTarget).get('search') ?? '').trim())
          setPage(1)
        }}>
          <label className="grid gap-1 text-sm">Search faculty
            <Input name="search" type="search" maxLength={128} placeholder="Name, email, or major" />
          </label>
          <Button type="submit" variant="outline">Search</Button>
        </form>
        <SelectField name="faculty_status" label="Account status" options={statuses} value={status}
          onChange={(event) => { setStatus(event.target.value); setPage(1) }} />
        {has('users.create') && <Button onClick={() => setEditing(null)}>Add faculty</Button>}
        <Link to="/faculty-designations" className="mb-1 text-sm underline">Term designations and workload limits</Link>
        {has('scheduling-inputs.view') && <Link to="/scheduling-inputs" className="mb-1 text-sm underline">Eligibility and availability</Link>}
      </div>
      {lifecycle.error && <FormAlert message={errorMessage(lifecycle.error)} />}
      <QueryContent query={rows} loadingLabel="Loading faculty accounts">
        {(result) => (
          <>
            <DataTable rows={result.data} rowKey={(member) => member.public_id} emptyMessage="No faculty accounts match these filters."
              columns={[
                { key: 'name', header: 'Name', cell: (member) => member.name },
                { key: 'email', header: 'Email', cell: (member) => member.email },
                { key: 'major', header: 'Major', cell: (member) => member.major ?? 'Unspecified' },
                { key: 'status', header: 'Status', cell: (member) => member.deleted_at ? 'Archived' : 'Active' },
                ...(canUpdate ? [
                  { key: 'hours', header: 'Workload hours', cell: (member: Faculty) => member.workload_hours },
                  { key: 'priority', header: 'Overload priority', cell: (member: Faculty) => member.overload_priority },
                  { key: 'approval', header: 'Approval record', cell: (member: Faculty) => member.approved_at ? 'Recorded' : 'Pending' },
                ] : []),
              ]}
              renderActions={canUpdate || canArchive ? (member) => (
                <div className="flex justify-end gap-2">
                  {canUpdate && !member.deleted_at && <Button size="sm" variant="outline" onClick={() => setEditing(member)}>Edit</Button>}
                  {canArchive && member.id !== user?.id && (
                    <Button size="sm" variant="outline" disabled={lifecycle.isPending} onClick={async () => {
                      const action = member.deleted_at ? 'Restore' : 'Archive'
                      if (await confirmAction(`${action} faculty account?`, action, member.name)) lifecycle.mutate(member)
                    }}>{member.deleted_at ? 'Restore' : 'Archive'}</Button>
                  )}
                </div>
              ) : undefined} />
            <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
              <p>{result.total} faculty accounts. Page {result.current_page} of {result.last_page}.</p>
              <div className="flex gap-2">
                <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>Previous</Button>
                <Button variant="outline" disabled={page >= result.last_page} onClick={() => setPage(page + 1)}>Next</Button>
              </div>
            </div>
          </>
        )}
      </QueryContent>
      {editing !== undefined && <FacultyEditor member={editing} close={() => setEditing(undefined)} refresh={refresh} />}
    </>
  )
}

function FacultyEditor({ member, close, refresh }: { member: Faculty | null; close: () => void; refresh: () => Promise<void> }) {
  const [genderId, setGenderId] = useState(member?.gender_id ?? '')
  const genders = useQuery({
    queryKey: ['faculty-genders'],
    queryFn: async () => {
      const items: { id: string; gender: string }[] = []
      for (let page = 1; ; page++) {
        const { data } = await api.get<Page<(typeof items)[number]>>('/genders', { params: { page } })
        items.push(...data.data)
        if (page >= data.last_page) return items
      }
    },
  })
  const save = useMutation({
    meta: { successMessage: member ? 'Faculty account updated' : 'Faculty account created' },
    mutationFn: (values: FormData) => {
      const body = Object.fromEntries([...values].map(([key, value]) => [key, value === '' ? null : value]))
      if (!body.password) delete body.password
      if (!values.has('approved_at')) body.approved_at = null
      return member ? api.patch(`/users/${member.public_id}`, body) : api.post('/users', body)
    },
    onSuccess: async () => { close(); await refresh() },
  })
  const errors = fieldErrors(save.error)
  const legacyName = !!member && !member.first_name && !member.last_name
  return (
    <Dialog open onOpenChange={(open) => { if (!open && !save.isPending) close() }}>
      <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
        <DialogTitle>{member ? 'Edit faculty account' : 'Add faculty account'}</DialogTitle>
        <form className="space-y-4" onSubmit={(event) => { event.preventDefault(); save.mutate(new FormData(event.currentTarget)) }}>
          <fieldset className="grid gap-3 sm:grid-cols-2" disabled={save.isPending}>
            {legacyName && <FacultyField name="name" label="Display name" value={member.name} required errors={errors} />}
            <FacultyField name="first_name" label="First name" value={member?.first_name} maxLength={32} required={!legacyName} errors={errors} />
            <FacultyField name="last_name" label="Last name" value={member?.last_name} maxLength={32} required={!legacyName} errors={errors} />
            <FacultyField name="middle_name" label="Middle name" value={member?.middle_name} maxLength={32} errors={errors} />
            <FacultyField name="email" label="Email" type="email" value={member?.email} maxLength={128} required errors={errors} />
            <FacultyField name="major" label="Major" value={member?.major} maxLength={255} errors={errors} />
            <FacultyField name="birth_date" label="Birth date" type="date" value={member?.birth_date} errors={errors} />
            <SelectField name="gender_id" label="Gender" placeholder={genders.isPending ? 'Loading options...' : 'Unspecified'}
              value={genderId} onChange={(event) => setGenderId(event.target.value)} disabled={!genders.isSuccess}
              error={errors.gender_id} options={(genders.data ?? []).map(({ id, gender }) => ({ value: id, label: gender }))} />
            <FacultyField name="workload_hours" label="Workload hours" type="number" value={member?.workload_hours ?? 0} required errors={errors} />
            <FacultyField name="overload_priority" label="Overload priority" type="number" value={member?.overload_priority ?? 0} required errors={errors} />
            <FacultyField name="password" label={member ? 'New password (optional)' : 'Initial password'}
              type="password" minLength={8} maxLength={256} required={!member} errors={errors} />
            <label className="flex items-center gap-2 self-center text-sm">
              <input type="checkbox" name="approved_at" defaultChecked={!!member?.approved_at}
                value={member?.approved_at ?? new Date().toISOString()} />
              Approval recorded
            </label>
            {errors.approved_at && <FormAlert message={errors.approved_at} />}
          </fieldset>
          {genders.error && <FormAlert message={errorMessage(genders.error)} />}
          {save.error && <FormAlert message={errorMessage(save.error)} />}
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" disabled={save.isPending} onClick={close}>Cancel</Button>
            <Button type="submit" disabled={save.isPending}>{save.isPending ? 'Saving...' : 'Save faculty'}</Button>
          </div>
        </form>
      </DialogContent>
    </Dialog>
  )
}

function FacultyField({ label, value, errors, ...props }: {
  label: string
  value?: string | number | null
  errors: Record<string, string>
  name: string
  type?: string
  required?: boolean
  minLength?: number
  maxLength?: number
}) {
  const error = errors[props.name]
  return (
    <label className="grid content-start gap-1 text-sm font-medium">
      {label}
      <Input {...props} defaultValue={value ?? ''} min={props.type === 'number' ? 0 : undefined}
        autoComplete={props.type === 'password' ? 'new-password' : undefined} aria-invalid={!!error} />
      {error && <span className="text-destructive">{error}</span>}
    </label>
  )
}
