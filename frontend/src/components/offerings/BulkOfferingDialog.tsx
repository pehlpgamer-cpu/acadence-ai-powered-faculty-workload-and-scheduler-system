import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, errorMessage, fieldErrors } from '#/lib/api'
import { notifyAction } from '#/lib/alerts'
import { collegeSectionOptionsQueryOptions } from '#/lib/college-sections'
import { formatMinutes } from '#/lib/duration'
import { FormDialog } from '#/components/common/FormDialog'
import { FormAlert } from '#/components/common/FormAlert'
import { SearchFilter } from '#/components/common/SearchFilter'
import { Button } from '#/components/ui/button'

type Preview = { curriculum_version_id: string | null; data: {
  course_id: string; course_code: string; course_description: string; required_minutes: number; offering_id: string | null
}[] }

export function BulkOfferingDialog({ termId, open, onOpenChange }: {
  termId: string; open: boolean; onOpenChange: (open: boolean) => void
}) {
  return <FormDialog open={open} onOpenChange={onOpenChange} title="Add curriculum offerings">
    {open && <BulkOfferingForm key={termId} termId={termId} onClose={() => onOpenChange(false)} />}
  </FormDialog>
}

function BulkOfferingForm({ termId, onClose }: { termId: string; onClose: () => void }) {
  const [sectionId, setSectionId] = useState('')
  const [selected, setSelected] = useState<string[]>([])
  const sections = useQuery(collegeSectionOptionsQueryOptions(termId))
  const url = '/college-sections/' + sectionId + '/curriculum-offerings'
  const preview = useQuery({
    queryKey: ['curriculum-offerings', sectionId],
    enabled: Boolean(sectionId),
    queryFn: async ({ signal }) => (await api.get<Preview>(url, { signal })).data,
  })
  const queryClient = useQueryClient()
  const create = useMutation({
    mutationFn: () => api.post<{ created: unknown[]; already_offered: unknown[] }>(url, {
      curriculum_version_id: preview.data?.curriculum_version_id, course_ids: selected,
    }),
    onSuccess: async ({ data }) => {
      await Promise.all(['curriculum-offerings', 'course-offerings', 'term-dashboard', 'generation-preflight'].map(
        (key) => queryClient.invalidateQueries({ queryKey: [key] }),
      ))
      notifyAction(data.created.length + ' added, ' + data.already_offered.length + ' already offered', 'success')
      onClose()
    },
  })
  const error = create.error ?? preview.error ?? sections.error
  const missing = preview.data?.data.filter((row) => !row.offering_id) ?? []
  return (
    <div className="space-y-4">
      <FormAlert message={error ? Object.values(fieldErrors(error))[0] ?? errorMessage(error) : null} />
      <SearchFilter label="Section" value={sectionId} placeholder="Search sections"
        options={(sections.data ?? []).map((section) => ({ value: section.id, label: section.label }))}
        onChange={(id) => { if (!create.isPending) { setSectionId(id); setSelected([]); create.reset() } }} />
      {sectionId && preview.isPending && <p>Loading curriculum courses...</p>}
      {preview.data && preview.data.data.length === 0 && <p className="text-sm text-muted-foreground">
        {preview.data.curriculum_version_id ? 'This curriculum has no courses for the section year and semester.' : 'Assign a curriculum to this section first.'}
      </p>}
      {missing.length > 0 && <Button type="button" variant="outline" disabled={create.isPending}
        onClick={() => setSelected(selected.length ? [] : missing.slice(0, 100).map((row) => row.course_id))}>
        {selected.length ? 'Clear selection' : 'Select available courses'}
      </Button>}
      <div className="max-h-72 space-y-1 overflow-y-auto">
        {preview.data?.data.map((row) => (
          <label key={row.course_id} className="flex items-start gap-3 rounded border p-2 text-sm">
            <input type="checkbox" checked={Boolean(row.offering_id) || selected.includes(row.course_id)}
              disabled={Boolean(row.offering_id) || create.isPending || (selected.length === 100 && !selected.includes(row.course_id))}
              onChange={(event) => setSelected(event.target.checked ? [...selected, row.course_id] : selected.filter((id) => id !== row.course_id))} />
            <span>{row.course_code} - {row.course_description}
              <span className="block text-muted-foreground">{formatMinutes(row.required_minutes)} weekly{row.offering_id ? ' - Already offered' : ''}</span>
            </span>
          </label>
        ))}
      </div>
      <Button disabled={!selected.length || !preview.data?.curriculum_version_id || create.isPending}
        onClick={() => create.mutate()}>Add {selected.length} selected</Button>
    </div>
  )
}
