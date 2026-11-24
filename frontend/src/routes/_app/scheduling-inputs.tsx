import { DataTable } from '#/components/common/DataTable'
import { confirmAction } from '#/lib/alerts'
import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { QueryContent } from '#/components/common/QueryContent'
import { SelectField } from '#/components/common/SelectField'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { useCurrentUser } from '#/hooks/use-auth'
import { api, errorMessage, fieldErrors, type Page } from '#/lib/api'
import { scheduleDays } from '#/lib/workload-schedules'

export const Route = createFileRoute('/_app/scheduling-inputs')({
  staticData: { title: 'Workload Settings' },
  component: SchedulingInputsPage,
})

type Row = { id: string | number } & Record<string, string | number | null>
type Field = {
  name: string
  label: string
  type?: 'text' | 'number' | 'email' | 'password' | 'time' | 'date' | 'datetime-local'
  list?: string
  labelField?: string
  choices?: string[]
  optional?: boolean
}
type Catalog = {
  title: string
  resource: string
  fields: Field[]
  editFields?: Field[]
  displayFields?: Field[]
  readPermission?: string
  writePermission?: string
  termScoped?: boolean
}

const textField = (name: string, label: string): Field => ({ name, label })
const choice = (name: string, label: string, list: string, labelField: string): Field =>
  ({ name, label, list, labelField })
const numberField = (name: string, label: string, optional = false): Field =>
  ({ name, label, type: 'number', optional })

const facultyProfileFields: Field[] = [
  textField('first_name', 'First name'), { ...textField('middle_name', 'Middle name'), optional: true },
  textField('last_name', 'Last name'), { ...textField('major', 'Major'), optional: true },
  { name: 'birth_date', label: 'Birth date', type: 'date', optional: true },
  { ...choice('gender_id', 'Gender', '/genders', 'gender'), optional: true },
  numberField('workload_hours', 'Workload hours'), numberField('overload_priority', 'Overload priority'),
  { name: 'approved_at', label: 'Approved at', type: 'datetime-local', optional: true },
]

const catalogs: Catalog[] = [
  { title: 'Rooms', resource: 'rooms', fields: [
    textField('name', 'Room name'), choice('building_id', 'Building', '/buildings', 'name'),
    choice('room_type_id', 'Room type', '/room-types', 'type'), numberField('capacity', 'Capacity', true),
  ] },
  ...['Room', 'Workload'].map((name) => ({
    title: `${name} Types`, resource: `${name.toLowerCase()}-types`, fields: [textField('type', 'Type')],
  })),
  { title: 'Faculty', resource: 'users', readPermission: 'faculty-designations.assign', termScoped: true, fields: [
    ...facultyProfileFields, { name: 'email', label: 'Email', type: 'email' },
    { name: 'password', label: 'Password', type: 'password' },
  ], displayFields: [textField('name', 'Name'), textField('email', 'Email'), textField('designation_name', 'Designation')],
  editFields: [textField('name', 'Display name'), ...facultyProfileFields.map((field) =>
    field.name === 'first_name' || field.name === 'last_name' ? { ...field, optional: true } : field),
    { name: 'email', label: 'Email', type: 'email' }] },
  { title: 'Faculty Eligibility', resource: 'faculty-courses', termScoped: true, fields: [
    choice('course_id', 'Course', '/courses', 'course_code'), choice('faculty_id', 'Faculty', 'faculty', 'name'),
  ], editFields: [] },
  { title: 'Room Eligibility', resource: 'course-rooms', fields: [
    choice('course_id', 'Course', '/courses', 'course_code'), choice('room_id', 'Room', '/rooms', 'name'),
    numberField('priority', 'Preference priority'),
  ], editFields: [numberField('priority', 'Preference priority')] },
  { title: 'Availability', resource: 'scheduling-windows', termScoped: true,
    readPermission: 'scheduling-windows.manage', writePermission: 'scheduling-windows.manage', fields: [
      { name: 'kind', label: 'Window type', choices: ['operating', 'available', 'unavailable'] },
      { ...choice('faculty_id', 'Faculty', 'faculty', 'name'), optional: true },
      { ...choice('room_id', 'Room', '/rooms', 'name'), optional: true },
      { name: 'day', label: 'Day', choices: [...scheduleDays] },
      { name: 'time_start', label: 'Start', type: 'time' }, { name: 'time_end', label: 'End', type: 'time' },
    ], editFields: [] },
]

async function allRows(url: string) {
  const rows: Row[] = []
  let page = 1
  let lastPage = 1
  do {
    const { data } = await api.get<Page<Row>>(url, { params: { page } })
    rows.push(...data.data)
    lastPage = data.last_page
    page++
  } while (page <= lastPage)
  return rows
}

function SchedulingInputsPage() {
  const { data: user } = useCurrentUser()
  const available = catalogs.filter((catalog) =>
    user?.permissions.includes(catalog.readPermission ?? `${catalog.resource}.index`),
  )
  const [selected, setSelected] = useState('')
  const catalog = available.find((entry) => entry.resource === selected) ?? available[0]
  if (!catalog || !user) return <FormAlert message="You do not have permission to view workload inputs." />

  return (
    <>
      <PageHeader title="Workload Settings" />
      <div className="flex flex-wrap gap-2">
        {available.map((entry) => (
          <Button key={entry.resource} variant={entry === catalog ? 'default' : 'outline'}
            onClick={() => setSelected(entry.resource)}>{entry.title}</Button>
        ))}
      </div>
      {catalog.termScoped ? (
        <TermScope>
          {(term, readOnly) => <CatalogPanel key={`${term.id}:${catalog.resource}`} catalog={catalog}
            permissions={user.permissions} termId={term.id} readOnly={readOnly && catalog.resource === 'scheduling-windows'} />}
        </TermScope>
      ) : <CatalogPanel key={catalog.resource} catalog={catalog} permissions={user.permissions} />}
    </>
  )
}

function CatalogPanel({ catalog, permissions, termId, readOnly = false }: {
  catalog: Catalog
  permissions: string[]
  termId?: string
  readOnly?: boolean
}) {
  const client = useQueryClient()
  const [page, setPage] = useState(1)
  const [editing, setEditing] = useState<Row | null>()
  const termUrl = `/academic-terms/${termId}`
  const url = catalog.resource === 'scheduling-windows' ? `${termUrl}/scheduling-windows` : `/${catalog.resource}`
  const listUrl = catalog.resource === 'users' ? `${termUrl}/faculty` : url
  const can = (action: string) => !readOnly && permissions.includes(catalog.writePermission ?? `${catalog.resource}.${action}`)
  const columns = catalog.displayFields ?? catalog.fields.filter((field) => field.type !== 'password')
  const rows = useQuery({
    queryKey: ['scheduling-inputs', listUrl, page],
    queryFn: async () => (await api.get<Page<Row>>(listUrl, { params: { page } })).data,
  })
  const lists = useQuery({
    queryKey: ['scheduling-inputs', catalog.resource, 'options', termId],
    queryFn: async () => Object.fromEntries(await Promise.all(catalog.fields.flatMap((field) => {
      if (!field.list) return []
      const path = field.list === 'faculty' ? `${termUrl}/faculty` : field.list
      return [allRows(path).then((items) => [field.name, items.map((row) => ({
        value: String(row.id), label: String(row[field.labelField ?? 'name']),
      }))] as const)]
    }))),
  })
  const refresh = async () => {
    setEditing(undefined)
    await Promise.all([
      client.invalidateQueries({ queryKey: ['scheduling-inputs'] }),
      client.invalidateQueries({ queryKey: ['faculty-designations'] }),
      client.invalidateQueries({ queryKey: ['room-types'] }),
      client.invalidateQueries({ queryKey: ['generation-preflight'] }),
    ])
  }
  const save = useMutation({
    mutationFn: (body: Record<string, FormDataEntryValue | null>) => editing
      ? api.patch(`${url}/${editing.id}`, body) : api.post(url, body),
    onSuccess: refresh,
  })
  const remove = useMutation({
    mutationFn: (id: string | number) => api.delete(`${url}/${id}`),
    onSuccess: async () => {
      if (page > 1 && rows.data?.data.length === 1) setPage(page - 1)
      await refresh()
    },
  })
  const fields = editing ? (catalog.editFields ?? catalog.fields).filter((field) =>
    !(catalog.resource === 'users' && editing.first_name && editing.last_name && field.name === 'name'),
  ) : catalog.fields

  return (
    <section className="space-y-3 rounded-lg border p-4">
      <h2 className="text-lg font-semibold">{catalog.title}</h2>
      {catalog.resource === 'scheduling-windows' && <p>Operating hours apply to everyone. Select one faculty member or room for an availability window.</p>}
      {can('create') && <Button onClick={() => { save.reset(); setEditing(null) }}>Add record</Button>}
      {remove.error && <FormAlert message={errorMessage(remove.error)} />}
      <QueryContent query={rows} loadingLabel={`Loading ${catalog.title.toLowerCase()}`}>
        {(result) => (
          <>
            <DataTable<Row>
              rows={result.data}
              rowKey={(row) => String(row.id)}
              emptyMessage="No records on this page."
              columns={columns.map((field) => ({
                key: field.name,
                header: field.label,
                cell: (row) => {
                  const value = row[field.name]
                  if (value == null) return <span className="text-muted-foreground">—</span>
                  return lists.data?.[field.name]?.find((option) => option.value === String(value))?.label ?? value
                },
              }))}
              renderActions={can('delete') || (can('update') && catalog.editFields?.length !== 0) ? (row) => (
                <div className="flex justify-end gap-2">
                  {can('update') && catalog.editFields?.length !== 0 && (
                    <Button size="sm" variant="outline" onClick={() => { save.reset(); setEditing(row) }}>Edit</Button>
                  )}
                  {can('delete') && <Button size="sm" variant="ghost" disabled={remove.isPending} onClick={async () => {
                    if (await confirmAction('Remove this record?', 'Remove')) remove.mutate(row.id)
                  }}>Remove</Button>}
                </div>
              ) : undefined}
            />
            {result.last_page > 1 && (
              <div className="flex flex-wrap items-center gap-2">
                <Button variant="outline" disabled={page === 1} onClick={() => setPage(page - 1)}>Previous</Button>
                <span>Page {page} of {result.last_page}</span>
                <Button variant="outline" disabled={page >= result.last_page} onClick={() => setPage(page + 1)}>Next</Button>
              </div>
            )}
          </>
        )}
      </QueryContent>
      {(editing !== undefined) && (
        <QueryContent query={lists} loadingLabel="Loading form options">
          {(options) => (
            <form key={editing?.id ?? 'new'} className="grid gap-3 border-t pt-3 sm:grid-cols-2" onSubmit={(event) => {
              event.preventDefault()
              const body = Object.fromEntries(new FormData(event.currentTarget))
              save.mutate(Object.fromEntries(Object.entries(body).map(([key, value]) => [key, value === '' ? null : value])))
            }}>
              {save.error && <FormAlert message={Object.values(fieldErrors(save.error))[0] ?? errorMessage(save.error)} />}
              {fields.map((field) => {
                const rawValue = String(editing?.[field.name] ?? (field.type === 'number' && catalog.resource === 'users' ? 0 : ''))
                const value = field.type === 'datetime-local' ? rawValue.replace(' ', 'T').slice(0, 16)
                  : field.type === 'date' ? rawValue.slice(0, 10) : rawValue
                return field.list || field.choices ? (
                  <SelectField key={field.name} name={field.name} label={field.label} placeholder={field.optional ? 'None' : 'Select'}
                    options={options[field.name] ?? field.choices?.map((item) => ({ value: item, label: item })) ?? []}
                    required={!field.optional} defaultValue={value} />
                ) : (
                  <label key={field.name} className="grid gap-1">{field.label}
                    <Input name={field.name} type={field.type ?? 'text'} min={field.type === 'number' ? 0 : undefined}
                      required={!field.optional}
                      defaultValue={value} />
                  </label>
                )
              })}
              <div className="flex gap-2">
                <Button disabled={save.isPending}>Save</Button>
                <Button type="button" variant="ghost" onClick={() => setEditing(undefined)}>Cancel</Button>
              </div>
            </form>
          )}
        </QueryContent>
      )}
    </section>
  )
}
