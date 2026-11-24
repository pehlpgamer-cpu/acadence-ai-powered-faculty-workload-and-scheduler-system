import { DataTable } from '#/components/common/DataTable'
import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FormAlert } from '#/components/common/FormAlert'
import { QueryContent } from '#/components/common/QueryContent'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { Textarea } from '#/components/ui/textarea'
import { api, errorMessage } from '#/lib/api'

export type WorkloadPolicyLimits = {
  id: number
  teaching_limit: string | number
  research_limit: string | number
  teaching_unit: string
  research_unit: string
}

type Revision = WorkloadPolicyLimits & {
  teaching_per_scheduled_hour: string | number | null
  teaching_per_course_unit: string | number | null
  credit_conversion_rules: string | null
  changed_by: number
  created_at: string
}

export function WorkloadPolicyEditor({ termId, designations, readOnly }: {
  termId: string
  designations: { id: string; name: string }[]
  readOnly: boolean
}) {
  const [designationId, setDesignationId] = useState('')
  const url = `/academic-terms/${termId}/workload-policies/${designationId}`
  const query = useQuery({
    queryKey: ['faculty-designations', 'workload-policy', termId, designationId],
    queryFn: async () => (await api.get<{ data: Revision[] }>(url)).data.data,
    enabled: !!designationId,
  })

  return (
    <section className="space-y-3 rounded-lg border p-4">
      <h2 className="text-lg font-semibold">Workload policies</h2>
      <label className="grid max-w-sm gap-1">
        Designation
        <select className="rounded-md border bg-background p-2" value={designationId}
          onChange={(event) => setDesignationId(event.target.value)}>
          <option value="">Select a designation</option>
          {designations.map(({ id, name }) => <option key={id} value={id}>{name}</option>)}
        </select>
      </label>
      {designationId && (
        <QueryContent query={query} loadingLabel="Loading workload policy">
          {(revisions) => (
            <>
              {!readOnly && <PolicyForm key={`${designationId}:${revisions[0]?.id}`} url={url} current={revisions[0]} />}
              {revisions.length ? (
                <details>
                  <summary className="cursor-pointer">Policy history</summary>
                  <DataTable rows={revisions} rowKey={(row) => String(row.id)} emptyMessage="No policy revisions."
                    columns={[
                      { key: 'date', header: 'Changed at', cell: (row) => row.created_at },
                      { key: 'user', header: 'Changed by', cell: (row) => 'User #' + row.changed_by },
                      { key: 'teaching', header: 'Teaching limit', cell: (row) => row.teaching_limit + ' ' + row.teaching_unit },
                      { key: 'research', header: 'Research limit', cell: (row) => row.research_limit + ' ' + row.research_unit },
                      { key: 'conversion', header: 'Teaching credit conversion', cell: (row) => (
                        <div>
                          {row.teaching_per_scheduled_hour !== null && <p>{row.teaching_per_scheduled_hour} {row.teaching_unit} per teaching hour</p>}
                          {row.teaching_per_course_unit !== null && <p>{row.teaching_per_course_unit} {row.teaching_unit} per course unit</p>}
                          {row.credit_conversion_rules && <p className="whitespace-pre-wrap">{row.credit_conversion_rules}</p>}
                        </div>
                      ) },
                    ]}
                  />
                </details>
              ) : <p>workload policy not configured</p>}
            </>
          )}
        </QueryContent>
      )}
    </section>
  )
}

function PolicyForm({ url, current }: { url: string; current?: Revision }) {
  const client = useQueryClient()
  const save = useMutation({
    mutationFn: (fields: FormData) => api.put(url, Object.fromEntries(fields)),
    onSuccess: () => Promise.all([
      client.invalidateQueries({ queryKey: ['faculty-designations'] }),
      client.invalidateQueries({ queryKey: ['workload-calendar'] }),
      client.invalidateQueries({ queryKey: ['dashboard'] }),
      client.invalidateQueries({ queryKey: ['generation-review'] }),
    ]),
  })

  return (
    <form className="space-y-3" onSubmit={(event) => {
      event.preventDefault()
      save.mutate(new FormData(event.currentTarget))
    }}>
      {save.error && <FormAlert message={errorMessage(save.error)} />}
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="grid gap-1">
          Teaching limit
          <Input name="teaching_limit" type="number" min="0" max="99999999.99" step="0.01" required defaultValue={current?.teaching_limit} />
        </label>
        <label className="grid gap-1">
          Teaching unit
          <Input name="teaching_unit" required maxLength={40} defaultValue={current?.teaching_unit} />
        </label>
        <label className="grid gap-1">
          Research limit
          <Input name="research_limit" type="number" min="0" max="99999999.99" step="0.01" required defaultValue={current?.research_limit} />
        </label>
        <label className="grid gap-1">
          Research unit
          <Input name="research_unit" required maxLength={40} defaultValue={current?.research_unit} />
        </label>
      </div>
      <fieldset className="grid gap-3 sm:grid-cols-2">
        <legend className="font-medium">Teaching credit conversion</legend>
        <p className="sm:col-span-2 text-sm text-muted-foreground">The rates are added together. Course units count once per offering. Set at least one rate to enforce the teaching limit.</p>
        <label className="grid gap-1">
          Credit per teaching hour
          <Input name="teaching_per_scheduled_hour" type="number" min="0" max="999999.9999" step="0.0001" defaultValue={current?.teaching_per_scheduled_hour ?? ''} />
        </label>
        <label className="grid gap-1">
          Credit per course unit
          <Input name="teaching_per_course_unit" type="number" min="0" max="999999.9999" step="0.0001" defaultValue={current?.teaching_per_course_unit ?? ''} />
        </label>
      </fieldset>
      <label className="grid gap-1">
        Workload-credit conversion rules
        <Textarea name="credit_conversion_rules" maxLength={4000} defaultValue={current?.credit_conversion_rules ?? ''} />
      </label>
      <Button disabled={save.isPending}>Save policy</Button>
    </form>
  )
}
