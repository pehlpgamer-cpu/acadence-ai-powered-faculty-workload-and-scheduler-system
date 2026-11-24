import { DataTable } from '#/components/common/DataTable'
import { confirmAction } from '#/lib/alerts'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from '#/components/ui/dialog'
import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useBlocker } from '@tanstack/react-router'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { FormAlert } from '#/components/common/FormAlert'
import { useWorkloadPreview } from '#/hooks/use-workload-preview'
import { api, errorMessage, fieldErrors } from '#/lib/api'
import { scheduleDays } from '#/lib/workload-schedules'

type Block = { day: string; time_start: string; time_end: string }
type Activity = {
  id: number
  title: string
  credited_workload: string | number
  blocks: Block[]
}

export type ResearchSummary = {
  credited_workload: string
  activities: Activity[]
}
export type ResearchAssessment = {
  excess: string
  status: 'normal' | 'at_limit' | 'exceeded'
}

export function ResearchActivities({
  summary,
  assessment,
  url,
  editable,
  unit,
  initialId,
}: {
  summary: ResearchSummary
  assessment: ResearchAssessment | null
  url: string
  editable: boolean
  initialId?: number
  unit?: string
}) {
  const client = useQueryClient()
  const initial = summary.activities.find((a) => a.id === initialId)
  const [editing, setEditing] = useState<Activity | null | undefined>(initial)
  const [blocks, setBlocks] = useState<Block[]>(
    initial?.blocks.map((b) => ({
      day: b.day,
      time_start: b.time_start.slice(0, 5),
      time_end: b.time_end.slice(0, 5),
    })) ?? [],
  )
  const [dirty, setDirty] = useState(false)
  useBlocker({
    shouldBlockFn: async () => dirty && !(await discard()),
    enableBeforeUnload: dirty,
  })
  const discard = async () =>
    !dirty ||
    (await confirmAction('Discard unsaved research changes?', 'Discard'))
  const save = useMutation({
    meta: { successMessage: 'Research workload saved' },
    mutationFn: async (values: FormData) => {
      const input = { ...Object.fromEntries(values), blocks }
      if (editing) await api.put(`${url}/${editing.id}`, input)
      else await api.post(url, input)
    },
    onSuccess: async () => {
      setEditing(undefined)
      setDirty(false)
      await client.invalidateQueries({ queryKey: ['faculty-designations'] })
      await client.invalidateQueries({ queryKey: ['schedule-versions'] })
      await client.invalidateQueries({ queryKey: ['dashboard'] })
      await Promise.all([
        client.invalidateQueries({ queryKey: ['workload-calendar'] }),
        client.invalidateQueries({ queryKey: ['generation-preflight'] }),
        client.invalidateQueries({ queryKey: ['generation-review'] }),
      ])
    },
  })
  const [title, setTitle] = useState(initial?.title ?? '')
  const [credit, setCredit] = useState(String(initial?.credited_workload ?? ''))
  const payload =
    editing !== undefined &&
    title.trim() &&
    credit !== '' &&
    blocks.every((b) => b.time_start && b.time_end)
      ? { title, credited_workload: credit, blocks }
      : null
  const preview = useWorkloadPreview<{
    assessment: {
      actual: string
      limit: string
      excess: string
      status: string
    } | null
    unit: string
  }>(editing ? url + '/' + editing.id + '/preview' : url + '/preview', payload)
  const remove = useMutation({
    meta: { successMessage: 'Research workload removed' },
    mutationFn: (id: number) => api.delete(`${url}/${id}`),
    onSuccess: async () => {
      setEditing(undefined)
      setDirty(false)
      await client.invalidateQueries({ queryKey: ['faculty-designations'] })
      await client.invalidateQueries({ queryKey: ['schedule-versions'] })
      await client.invalidateQueries({ queryKey: ['dashboard'] })
      await Promise.all([
        client.invalidateQueries({ queryKey: ['workload-calendar'] }),
        client.invalidateQueries({ queryKey: ['generation-preflight'] }),
        client.invalidateQueries({ queryKey: ['generation-review'] }),
      ])
    },
  })
  const edit = async (activity: Activity | null) => {
    if (!(await discard())) return
    setDirty(false)
    setTitle(activity?.title ?? '')
    setCredit(String(activity?.credited_workload ?? ''))
    setEditing(activity)
    setBlocks(
      activity?.blocks.map((block) => ({
        day: block.day,
        time_start: block.time_start.slice(0, 5),
        time_end: block.time_end.slice(0, 5),
      })) ?? [],
    )
    save.reset()
  }

  const close = async () => {
    if (!save.isPending && (await discard())) {
      setDirty(false)
      setEditing(undefined)
    }
  }

  return (
    <section className="space-y-3 border-t pt-3">
      <h3 className="font-medium">Research activities</h3>
      <p>
        Credited research workload: {summary.credited_workload} {unit}
      </p>
      {assessment?.status === 'exceeded' && (
        <p role="status">
          Research limit exceeded by {assessment.excess} {unit}.
        </p>
      )}
      {assessment?.status === 'at_limit' && (
        <p>Research workload is at the limit.</p>
      )}
      {assessment?.status === 'normal' && (
        <p>Research workload is within the limit.</p>
      )}
      {editable && (
        <Button variant="outline" onClick={() => edit(null)}>
          Add research workload
        </Button>
      )}
      {remove.error && <FormAlert message={errorMessage(remove.error)} />}
      <DataTable rows={summary.activities} rowKey={(activity) => String(activity.id)} emptyMessage="No research workload."
        columns={[
          { key: 'activity', header: 'Activity', cell: (activity) => activity.title },
          { key: 'workload', header: 'Credited workload', cell: (activity) => activity.credited_workload + ' ' + (unit ?? '') },
          { key: 'blocks', header: 'Scheduled blocks', cell: (activity) => activity.blocks.length || 'No time block' },
        ]}
        renderActions={editable ? (activity) => (
          <div className="flex justify-end gap-2">
                <Button variant="outline" onClick={() => edit(activity)}>
                  Edit
                </Button>
                <Button
                  variant="ghost"
                  disabled={remove.isPending}
                  onClick={async () => {
                    if (
                      await confirmAction(
                        'Remove research workload?',
                        'Remove',
                        activity.title,
                      )
                    )
                      remove.mutate(activity.id)
                  }}
                >
                  Remove
                </Button>
              </div>
        ) : undefined}
      />
      {summary.activities.some((activity) => activity.blocks.length > 0) && (
        <div className="space-y-2">
          <h4 className="font-medium">Research workload blocks</h4>
          <table className="w-full text-left text-sm">
            <thead>
              <tr>
                <th>Day</th>
                <th>Time</th>
                <th>Activity</th>
              </tr>
            </thead>
            <tbody>
              {scheduleDays.flatMap((day) =>
                summary.activities.flatMap((activity) =>
                  activity.blocks
                    .filter((block) => block.day === day)
                    .map((block) => (
                      <tr
                        key={`${activity.id}:${day}:${block.time_start}:${block.time_end}`}
                      >
                        <td className="capitalize">{day}</td>
                        <td>
                          {block.time_start.slice(0, 5)}–
                          {block.time_end.slice(0, 5)}
                        </td>
                        <td>{activity.title}</td>
                      </tr>
                    )),
                ),
              )}
            </tbody>
          </table>
        </div>
      )}
      {editable && editing !== undefined && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open) void close()
          }}
        >
          <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
              <DialogTitle>
                {editing ? 'Edit research workload' : 'Add research workload'}
              </DialogTitle>
            </DialogHeader>
            <form
              key={editing?.id ?? 'new'}
              className="space-y-3 rounded-md border p-3"
              onChange={() => setDirty(true)}
              onSubmit={(event) => {
                event.preventDefault()
                if (preview.ready)
                  save.mutate(new FormData(event.currentTarget))
              }}
            >
              {save.error && <FormAlert message={errorMessage(save.error)} />}
              <label className="grid gap-1">
                Title
                <Input
                  name="title"
                  required
                  maxLength={255}
                  value={title}
                  onChange={(e) => setTitle(e.target.value)}
                />
              </label>
              <label className="grid gap-1">
                Credited workload
                <Input
                  name="credited_workload"
                  required
                  type="number"
                  min="0"
                  max="99999999.99"
                  step="0.01"
                  value={credit}
                  onChange={(e) => setCredit(e.target.value)}
                />
              </label>
              {blocks.map((block, index) => (
                <fieldset
                  key={index}
                  className="flex flex-wrap items-end gap-2"
                >
                  <legend>Research block {index + 1}</legend>
                  {(['day', 'time_start', 'time_end'] as const).map((field) => {
                    const change = (value: string) =>
                      setBlocks((previous) =>
                        previous.map((entry, i) =>
                          i === index ? { ...entry, [field]: value } : entry,
                        ),
                      )
                    return (
                      <label key={field} className="grid gap-1">
                        {
                          { day: 'Day', time_start: 'Start', time_end: 'End' }[
                            field
                          ]
                        }
                        {field === 'day' ? (
                          <select
                            className="rounded-md border bg-background p-2"
                            value={block.day}
                            onChange={(event) => change(event.target.value)}
                          >
                            {scheduleDays.map((day) => (
                              <option key={day} value={day}>
                                {day}
                              </option>
                            ))}
                          </select>
                        ) : (
                          <Input
                            type="time"
                            required
                            value={block[field]}
                            onChange={(event) => change(event.target.value)}
                          />
                        )}
                      </label>
                    )
                  })}
                  <Button
                    type="button"
                    variant="ghost"
                    onClick={() => {
                      setDirty(true)
                      setBlocks(blocks.filter((_, i) => i !== index))
                    }}
                  >
                    Remove block
                  </Button>
                </fieldset>
              ))}
              <div className="flex flex-wrap gap-2">
                <Button
                  type="button"
                  variant="outline"
                  disabled={blocks.length >= 100}
                  onClick={() => {
                    setDirty(true)
                    setBlocks([
                      ...blocks,
                      { day: 'mon', time_start: '', time_end: '' },
                    ])
                  }}
                >
                  Add time block
                </Button>
                {preview.checking && (
                  <span role="status">Checking workload…</span>
                )}
                {preview.error && (
                  <>
                    <FormAlert
                      message={
                        Object.values(fieldErrors(preview.error)).join(' ') ||
                        errorMessage(preview.error)
                      }
                    />
                    <Button type="button" onClick={() => void preview.retry()}>
                      Retry check
                    </Button>
                  </>
                )}
                {preview.data?.assessment && (
                  <p role="status">
                    Projected research: {preview.data.assessment.actual} /{' '}
                    {preview.data.assessment.limit} {preview.data.unit}{' '}
                    {preview.data.assessment.status === 'exceeded' &&
                      ' · Over limit by ' + preview.data.assessment.excess}
                  </p>
                )}
                <Button disabled={!preview.ready || save.isPending}>
                  Save activity
                </Button>
                <Button
                  type="button"
                  variant="ghost"
                  onClick={() => void close()}
                >
                  Cancel
                </Button>
              </div>
            </form>
          </DialogContent>
        </Dialog>
      )}
    </section>
  )
}
