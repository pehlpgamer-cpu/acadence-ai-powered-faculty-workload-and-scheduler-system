import { useState } from 'react'
import { isAxiosError } from 'axios'
import { queryOptions, useMutation, useQueryClient } from '@tanstack/react-query'
import { api, errorMessage, fieldErrors } from '#/lib/api'
import { confirmAction, notifyAction } from '#/lib/alerts'
import { DataTable } from '#/components/common/DataTable'
import { FormDialog } from '#/components/common/FormDialog'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { Button } from '#/components/ui/button'

export type SavedDeepSeekKey = { id: string; label: string }
const url = '/deepseek-keys'

export const deepSeekKeysQuery = (userId: string | number | undefined) => queryOptions({
  queryKey: ['deepseek-keys', userId],
  enabled: userId !== undefined,
  queryFn: async ({ signal }) => (await api.get<{ data: SavedDeepSeekKey[] }>(url, { signal })).data.data,
})

export function DeepSeekKeys({ keys, userId }: {
  keys: SavedDeepSeekKey[]
  userId: string | number | undefined
}) {
  const [open, setOpen] = useState(false)
  return (
    <>
      <Button type="button" variant="outline" onClick={() => setOpen(true)}>Manage DeepSeek keys</Button>
      <FormDialog open={open} onOpenChange={setOpen} title="Saved DeepSeek keys"
        description="Your keys are private to your account. Replace a key to rotate it.">
        <KeyEditor keys={keys} userId={userId} />
      </FormDialog>
    </>
  )
}

function KeyEditor({ keys, userId }: {
  keys: SavedDeepSeekKey[]
  userId: string | number | undefined
}) {
  const client = useQueryClient()
  const [editing, setEditing] = useState<SavedDeepSeekKey | null>(null)
  const [formVersion, setFormVersion] = useState(0)
  const refresh = () => client.invalidateQueries({ queryKey: deepSeekKeysQuery(userId).queryKey })
  const save = useMutation({
    mutationFn: async (form: HTMLFormElement) => {
      const fields = new FormData(form)
      const key = String(fields.get('api_key') ?? '').trim()
      const body = { label: String(fields.get('label') ?? '').trim(), ...(key ? { api_key: key } : {}) }
      try {
        const result = editing
          ? await api.patch<{ data: SavedDeepSeekKey }>(url + '/' + editing.id, body)
          : await api.post<{ data: SavedDeepSeekKey }>(url, body)
        return result.data.data
      } catch (error) {
        if (isAxiosError(error) && error.config) delete error.config.data
        throw error
      } finally {
        const input = form.elements.namedItem('api_key')
        if (input instanceof HTMLInputElement) input.value = ''
      }
    },
    onSuccess: async () => {
      setEditing(null)
      setFormVersion((version) => version + 1)
      await refresh()
      notifyAction('DeepSeek key saved', 'success')
    },
  })
  const remove = useMutation({
    mutationFn: (id: string) => api.delete(url + '/' + id),
    onSuccess: async (_, id) => {
      if (editing?.id === id) setEditing(null)
      await refresh()
      notifyAction('DeepSeek key removed', 'success')
    },
  })

  const pending = save.isPending || remove.isPending
  const error = save.error ?? remove.error

  return (
    <div className="space-y-3">
      <FormAlert message={error ? Object.values(fieldErrors(error))[0] ?? errorMessage(error) : null} />
      <DataTable rows={keys} rowKey={(key) => key.id} emptyMessage="You have no saved keys."
        columns={[{ key: 'label', header: 'Label', cell: (key) => key.label }]}
        renderActions={(key) => (
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" size="sm" disabled={pending} onClick={() => {
              save.reset()
              setEditing(key)
            }}>Edit</Button>
            <Button type="button" variant="ghost" size="sm" disabled={pending} onClick={async () => {
              if (await confirmAction('Remove saved DeepSeek key?', 'Remove', key.label)) remove.mutate(key.id)
            }}>Remove</Button>
          </div>
        )}
      />
      <form key={editing?.id ?? formVersion} className="grid gap-2" onSubmit={(event) => {
        event.preventDefault()
        save.mutate(event.currentTarget)
      }}>
        <FormField id="saved-deepseek-label" name="label" label="Label" maxLength={80} required defaultValue={editing?.label} />
        <FormField id="saved-deepseek-secret" name="api_key" label={editing ? 'Replacement key (optional)' : 'DeepSeek API key'}
          type="password" autoComplete="new-password" spellCheck={false} maxLength={512} required={!editing} />
        <div className="flex gap-2">
          <Button type="submit" disabled={pending}>{editing ? 'Save changes' : 'Add key'}</Button>
          {editing && <Button type="button" variant="ghost" disabled={pending} onClick={() => {
            save.reset()
            setEditing(null)
          }}>Cancel edit</Button>}
        </div>
      </form>
    </div>
  )
}
