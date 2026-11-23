import { useState } from 'react'
import { createFileRoute } from '@tanstack/react-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { confirmAction, notifyAction } from '#/lib/alerts'
import { api, errorMessage, fieldErrors } from '#/lib/api'
import { Abilities } from '#/lib/auth'
import { curriculumUrl, curriculumsQueryOptions, type Curriculum, type Placement } from '#/lib/curriculum'
import { courseLabel, courseOptionsQueryOptions, semesterOptions, yearOptions } from '#/lib/courses'
import { programsQueryOptions } from '#/lib/programs'
import { useCan } from '#/hooks/use-auth'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { SearchFilter } from '#/components/common/SearchFilter'
import { SelectField } from '#/components/common/SelectField'
import { Button } from '#/components/ui/button'
import { Card, CardContent } from '#/components/ui/card'
import { Input } from '#/components/ui/input'

export const Route = createFileRoute('/_app/curriculum')({
  staticData: { title: 'Curriculum' },
  component: CurriculumPage,
})

function message(error: unknown) {
  return error ? Object.values(fieldErrors(error))[0] ?? errorMessage(error) : null
}

function CurriculumPage() {
  const programs = useQuery(programsQueryOptions())
  const [programId, setProgramId] = useState('')
  const canManage = useCan(Abilities.PROGRAMS_UPDATE)
  return (
    <div className="space-y-4">
      <PageHeader eyebrow="Academics" title="Curriculum" />
      <FormAlert message={message(programs.error)} />
      <SearchFilter label="Program" value={programId} placeholder="Search programs"
        options={(programs.data ?? []).map((program) => ({ value: program.id, label: program.code + ' - ' + program.name }))}
        onChange={setProgramId} />
      {programId && <ProgramCurriculum key={programId} programId={programId} canManage={canManage} />}
    </div>
  )
}

function ProgramCurriculum({ programId, canManage }: { programId: string; canManage: boolean }) {
  const queryClient = useQueryClient()
  const query = useQuery(curriculumsQueryOptions(programId))
  const [selectedId, setSelectedId] = useState('')
  const [name, setName] = useState('')
  const versions = query.data ?? []
  const selected = versions.find((version) => version.id === selectedId) ?? versions[0]
  const create = useMutation({
    mutationFn: (cloneFrom?: string) => api.post<{ data: Curriculum }>(curriculumUrl(programId), {
      name: name.trim(), clone_from: cloneFrom,
    }),
    onSuccess: async ({ data }) => {
      setName('')
      setSelectedId(data.data.id)
      await queryClient.invalidateQueries({ queryKey: ['curriculums', programId] })
      notifyAction('Curriculum draft created', 'success')
    },
  })
  return (
    <Card>
      <CardContent className="space-y-4">
        <FormAlert message={message(query.error ?? create.error)} />
        {versions.length > 0 && <SelectField name="version" label="Curriculum version"
          value={selected?.id ?? ''} onChange={(event) => setSelectedId(event.target.value)}
          options={versions.map((version) => ({ value: version.id, label: 'v' + version.version + ' - ' + version.name + ' (' + version.status + ')' }))} />}
        {canManage && <div className="flex flex-wrap items-end gap-2">
          <label className="grid gap-1 text-sm">New version name
            <Input maxLength={100} value={name} onChange={(event) => setName(event.target.value)} />
          </label>
          <Button type="button" disabled={!name.trim() || create.isPending} onClick={() => create.mutate(undefined)}>Create draft</Button>
          {selected && selected.status !== 'draft' && <Button type="button" variant="outline"
            disabled={!name.trim() || create.isPending} onClick={() => create.mutate(selected.id)}>Clone selected version</Button>}
        </div>}
        {selected && <VersionEditor key={selected.id + selected.status} programId={programId} version={selected} canManage={canManage} />}
      </CardContent>
    </Card>
  )
}

function VersionEditor({ programId, version, canManage }: { programId: string; version: Curriculum; canManage: boolean }) {
  const queryClient = useQueryClient()
  const catalog = useQuery(courseOptionsQueryOptions())
  const [placements, setPlacements] = useState<Placement[]>(version.courses.map(({ pivot }) => ({
    course_id: pivot.course_id, college_year: pivot.college_year, semester: pivot.semester,
  })))
  const [courseId, setCourseId] = useState('')
  const editable = canManage && version.status === 'draft'
  const byId = new Map([...version.courses, ...(catalog.data ?? [])].map((course) => [course.id, courseLabel(course)]))
  const action = useMutation({
    mutationFn: async (type: 'save' | 'publish' | 'retire') => {
      const url = curriculumUrl(programId) + '/' + version.id
      if (type === 'save' || type === 'publish') await api.patch(url, { placements })
      if (type !== 'save') await api.post(url + '/' + type)
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['curriculums', programId] })
      notifyAction('Curriculum updated', 'success')
    },
  })
  const updatePlacement = (id: string, change: Partial<Placement>) => {
    setPlacements((rows) => rows.map((row) => row.course_id === id ? { ...row, ...change } : row))
  }

  return (
    <div className="space-y-3">
      <FormAlert message={message(action.error ?? (editable ? catalog.error : null))} />
      {editable && <div className="flex flex-wrap items-end gap-2">
        <SearchFilter label="Course to place" value={courseId} placeholder="Search catalog"
          options={(catalog.data ?? []).filter((course) => !placements.some((row) => row.course_id === course.id))
            .map((course) => ({ value: course.id, label: courseLabel(course) }))}
          onChange={setCourseId} />
        <Button variant="outline" disabled={!courseId || action.isPending} onClick={() => {
          setPlacements([...placements, { course_id: courseId, college_year: 1, semester: 1 }])
          setCourseId('')
        }}>Add course</Button>
      </div>}
      {placements.length === 0 && <p className="text-sm text-muted-foreground">No course placements.</p>}
      {placements.map((row) => (
        <div key={row.course_id} className="grid items-end gap-2 border-t pt-2 md:grid-cols-[minmax(12rem,1fr)_8rem_10rem_auto]">
          <span className="min-w-0 text-sm font-medium">{byId.get(row.course_id) ?? row.course_id}</span>
          <SelectField name={'year-' + row.course_id} label="Year level" options={yearOptions} value={row.college_year}
            disabled={!editable || action.isPending} onChange={(event) => updatePlacement(row.course_id, { college_year: Number(event.target.value) })} />
          <SelectField name={'semester-' + row.course_id} label="Semester" options={semesterOptions} value={row.semester}
            disabled={!editable || action.isPending} onChange={(event) => updatePlacement(row.course_id, { semester: Number(event.target.value) })} />
          {editable && <Button variant="ghost" disabled={action.isPending}
            onClick={() => setPlacements(placements.filter((placement) => placement.course_id !== row.course_id))}>Remove</Button>}
        </div>
      ))}
      <div className="flex flex-wrap gap-2">
        {editable && <>
          <Button variant="outline" disabled={action.isPending} onClick={() => action.mutate('save')}>Save placements</Button>
          <Button disabled={action.isPending || placements.length === 0} onClick={async () => {
            if (await confirmAction('Publish this curriculum?', 'Publish', 'Publishing locks its course placements.')) action.mutate('publish')
          }}>Publish curriculum</Button>
        </>}
        {canManage && version.status === 'published' && <Button variant="outline" disabled={action.isPending} onClick={async () => {
          if (await confirmAction('Retire this curriculum?', 'Retire', 'Sections already using it can continue to do so.')) action.mutate('retire')
        }}>Retire curriculum</Button>}
      </div>
    </div>
  )
}
