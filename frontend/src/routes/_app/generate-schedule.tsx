import { GenerationOptionsFields, generationOptionsIssue, type GenerationOptions, type GenerationPresets } from '#/components/generation/GenerationOptions'
import { DataTable } from '#/components/common/DataTable'
import { CapacityCharts } from '#/components/dashboard/CapacityCharts'
import { GenerationRunDetails, type RunDetails } from '#/components/generation/GenerationRunDetails'
import { confirmAction } from '#/lib/alerts'
import { useEffect, useState } from 'react'
import { DeepSeekKeys, deepSeekKeysQuery } from '#/components/generation/DeepSeekKeys'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createFileRoute, Link } from '@tanstack/react-router'
import { TermScope } from '#/components/academic-terms/TermScope'
import { FormAlert } from '#/components/common/FormAlert'
import { PageHeader } from '#/components/common/PageHeader'
import { QueryContent } from '#/components/common/QueryContent'
import { SelectField } from '#/components/common/SelectField'
import { Button } from '#/components/ui/button'
import { useCan, useCurrentUser } from '#/hooks/use-auth'
import { api, errorMessage, fieldErrors, type Page } from '#/lib/api'
import { Abilities } from '#/lib/auth'
import { collegeSectionOptionsQueryOptions } from '#/lib/college-sections'
import { scheduleDays } from '#/lib/workload-schedules'

export const Route = createFileRoute('/_app/generate-schedule')({
  staticData: { title: 'Generate Workload' },
  component: GeneratePage,
})

type ProviderId = 'openai' | 'ollama' | 'deepseek'
const providerLabels: Record<ProviderId, string> = { openai: 'AI API (OpenAI)', ollama: 'Local LLM (Ollama)', deepseek: 'AI API (DeepSeek)' }
type GenerationProvider = { id: ProviderId; label: string; configured: boolean; unavailable_reason?: string | null }
type Run = RunDetails & { id: string; schedule_version_id: number; settings?: { provider?: ProviderId } }
type Version = { id: number; version: number; status: 'draft' | 'published' | 'archived' }
type TimetableRow = {
  id: string
  day: (typeof scheduleDays)[number]
  time_start: string
  time_end: string
  is_locked: boolean
  faculty?: { name: string }
  room?: { name: string }
  course_offering?: { course?: { course_code: string }; college_section?: { label: string } }
}
type Assessment = { actual: string; limit: string; excess: string; status: string }
type Workload = {
  faculty_id: number
  faculty_name: string
  designation: { designation_name: string } | null
  policy: { teaching_unit: string; research_unit: string } | null
  teaching_assessment: Assessment | null
  research_assessment: Assessment | null
  research: { activities: { id: number; title: string; blocks: { id: number; day: string; time_start: string; time_end: string }[] }[] }
}
type VersionDetail = Version & { snapshot: { entries: TimetableRow[]; faculty_workloads: Workload[] } }

const active = (run?: Run) => run?.status === 'queued' || run?.status === 'running'

function GeneratePage() {
  const canGenerate = useCan(Abilities.SCHEDULE_GENERATION_RUN)
  const userId = useCurrentUser().data?.id
  const savedKeys = useQuery(deepSeekKeysQuery(canGenerate ? userId : undefined))
  if (!canGenerate) return <FormAlert message="You do not have permission to generate workload." />

  return (
    <>
      <PageHeader featured title="Generate Workload" description="Build a draft, track each attempt, and review validation before publishing."
        actions={<DeepSeekKeys keys={savedKeys.data ?? []} userId={userId} />} />
      {savedKeys.error && <FormAlert message={errorMessage(savedKeys.error)} />}
      <TermScope>
        {(term, readOnly) => <TermGeneration key={term.id} termId={term.id} readOnly={readOnly} />}
      </TermScope>
    </>
  )
}

function TermGeneration({ termId, readOnly }: { termId: string; readOnly: boolean }) {
  const [scope, setScope] = useState('term')
  const [sectionIds, setSectionIds] = useState<string[]>([])
  const [workloadType, setWorkloadType] = useState('all')
  const [generationOptions, setGenerationOptions] = useState<GenerationOptions>()
  const [providerChoice, setProviderChoice] = useState<string>()
  const [deepSeekKey, setDeepSeekKey] = useState('')
  const userId = useCurrentUser().data?.id
  const savedKeys = useQuery(deepSeekKeysQuery(userId))
  const selectedKey = savedKeys.data?.find((key) => key.id === deepSeekKey)
  const [runId, setRunId] = useState<string>()
  const [requestKey, setRequestKey] = useState<string>()
  const client = useQueryClient()
  const termUrl = `/academic-terms/${termId}`
  const runsUrl = `${termUrl}/generation-runs`
  const selected = scope === 'sections' ? sectionIds : null
  const allTypes = workloadType === 'all'
  const canPublish = useCan(Abilities.SCHEDULE_VERSIONS_PUBLISH)
  const canViewCalendar = useCan(Abilities.WORKLOAD_SCHEDULES_INDEX)
  const sections = useQuery(collegeSectionOptionsQueryOptions(termId))
  const types = useQuery({
    queryKey: ['generation-workload-types'],
    queryFn: async () => {
      const rows: { id: string; type: string }[] = []
      for (let page = 1; ; page++) {
        const { data } = await api.get<Page<(typeof rows)[number]>>('/workload-types', { params: { page } })
        rows.push(...data.data)
        if (page >= data.last_page) return rows
      }
    },
  })
  const versions = useQuery({
    queryKey: ['schedule-versions', termId, 1],
    queryFn: async () => (await api.get<Page<Version>>(`${termUrl}/schedule-versions`)).data,
  })
  const history = useQuery({
    queryKey: ['generation-runs', termId, 'history'],
    queryFn: async () => (await api.get<Page<Run>>(runsUrl)).data.data,
    refetchInterval: (query) => query.state.data?.some(active) ? 3000 : 10000,
  })
  const selectedRun = runId ?? history.data?.[0]?.id
  const run = useQuery({
    queryKey: ['generation-runs', termId, selectedRun],
    queryFn: async () => (await api.get<Run>(`${runsUrl}/${selectedRun}`)).data,
    enabled: !!selectedRun,
    refetchInterval: (query) => !query.state.data || active(query.state.data) ? 1500 : false,
  })
  const preflight = useQuery({
    queryKey: ['generation-preflight', termId, selected, allTypes],
    queryFn: async () => (await api.get<{ issues: string[]; offerings: number; faculty: number; rooms: number; providers: GenerationProvider[]; presets: GenerationPresets }>(
      `${termUrl}/generation-preflight`, { params: { section_ids: selected, all_types: allTypes ? 1 : undefined } },
    )).data,
    enabled: !readOnly && (selected === null || (selected.length > 0 && selected.length <= 100)),
  })
  const effectiveOptions = generationOptions ?? preflight.data?.presets?.balanced
  const optionsIssue = generationOptionsIssue(effectiveOptions)
  const providers = preflight.data?.providers ?? []
  const configuredProviders = providers.filter((option) => option.configured)
  const provider = providers.find((option) => option.id === providerChoice)
    ?? (configuredProviders.length === 1 ? configuredProviders[0] : undefined)
    ?? (configuredProviders.length === 0 ? providers.find((option) => option.id === 'deepseek') : undefined)
  const start = useMutation({
    meta: { successMessage: 'Workload generation requested' },
    mutationFn: async (key: string) => {
        return (await api.post<{ id: string }>(runsUrl, {
          request_key: key,
          workload_type_id: allTypes ? null : workloadType,
          section_ids: selected,
          options: effectiveOptions,
          provider: provider?.id,
          ...(provider?.id === 'deepseek' ? { deepseek_key_id: selectedKey?.id } : {}),
        })).data
    },
    onSuccess: async ({ id }) => {
      setRequestKey(undefined)
      setRunId(id)
      await client.invalidateQueries({ queryKey: ['generation-runs', termId, 'history'] })
    },
  })

  useEffect(() => {
    if (run.data?.status !== 'completed' && run.data?.status !== 'failed') return
    void Promise.all([
      client.invalidateQueries({ queryKey: ['generation-runs', termId, 'history'] }),
      client.invalidateQueries({ queryKey: ['schedule-versions', termId] }),
      client.invalidateQueries({ queryKey: ['generation-review', termUrl] }),
      client.invalidateQueries({ queryKey: ['dashboard'] }),
      client.invalidateQueries({ queryKey: ['workload-calendar'] }),
      client.invalidateQueries({ queryKey: ['workload-schedules'] }),
      client.invalidateQueries({ queryKey: ['faculty-designations'] }),
      client.invalidateQueries({ queryKey: ['course-offerings'] }),
    ])
  }, [client, run.data?.id, run.data?.status, termId, termUrl])

  const lastVersion = versions.data?.data[0]
  const previous = versions.data?.data.find((version) => version.status !== 'draft')
  const canStart = !readOnly && versions.isSuccess && (!lastVersion || lastVersion.status === 'draft')
  const activeRun = history.data?.find(active)
  const busy = active(run.data) || (activeRun !== undefined && activeRun.id !== run.data?.id)
    || (selectedRun !== undefined && !run.data && !run.isError)
  const resultVersion = run.data?.status === 'completed' ? run.data.schedule_version_id : undefined
  const selectable = selected === null || (selected.length > 0 && selected.length <= 100)

  return (
    <>
      {versions.error && <FormAlert message={errorMessage(versions.error)} />}
      {!readOnly && lastVersion && lastVersion.status !== 'draft' && (
        <p>Start a new draft in <Link to="/schedule-versions" className="underline">Workload Versions</Link> before generating again.</p>
      )}
      {canStart && (
        <section className="space-y-3 rounded-lg border p-4">
          <h2 className="font-semibold">Choose the workload scope</h2>
          <SelectField name="scope" label="Scope" value={scope} disabled={start.isPending}
            onChange={(event) => { setScope(event.target.value); setRequestKey(undefined) }}
            options={[{ value: 'term', label: 'Entire term' }, { value: 'sections', label: 'Selected sections' }]} />
          {scope === 'sections' && (
            <QueryContent query={sections} loadingLabel="Loading sections">
              {(items) => (
                <fieldset className="max-h-48 space-y-1 overflow-y-auto rounded-md border p-2" disabled={start.isPending}>
                  <legend>Sections</legend>
                  {items.map((section) => (
                    <label key={section.id} className="flex items-center gap-2">
                      <input type="checkbox" checked={sectionIds.includes(section.id)} onChange={(event) => {
                        setRequestKey(undefined)
                        setSectionIds(event.target.checked ? [...sectionIds, section.id] : sectionIds.filter((id) => id !== section.id))
                      }} />
                      {section.label}
                    </label>
                  ))}
                  {!items.length && <p>No sections in this term.</p>}
                  {sectionIds.length > 100 && <FormAlert message="Select at most 100 sections per run." />}
                </fieldset>
              )}
            </QueryContent>
          )}
          <QueryContent query={types} loadingLabel="Loading workload types">
            {(items) => (
              <SelectField name="workload_type" label="Workload types"
                value={workloadType} disabled={start.isPending}
                options={[{ value: 'all', label: 'All workload types' }, ...items.map((type) => ({ value: type.id, label: type.type }))]}
                onChange={(event) => { setWorkloadType(event.target.value); setRequestKey(undefined) }} />
            )}
          </QueryContent>
          {allTypes && (
            <p className="text-sm text-muted-foreground">
              {scope === 'term'
                ? 'Uses each offering’s lecture and lab hours and places existing research blocks and unlocked consultation, extension, and other workload.'
                : 'Uses each selected offering’s lecture and lab hours. Research and other workload stay fixed when generating selected sections.'}
            </p>
          )}
          {selectable && (
            <QueryContent query={preflight} loadingLabel="Checking workload inputs">
              {(input) => (
                <>
                  <p>{input.offerings} offerings · {input.faculty} faculty · {input.rooms} rooms</p>
                  {input.presets && effectiveOptions && (
                    <GenerationOptionsFields presets={input.presets} value={effectiveOptions}
                      disabled={start.isPending || busy} wholeTerm={scope === 'term'} allTypes={allTypes}
                      onChange={(options) => {
                        setGenerationOptions(options)
                        setRequestKey(undefined)
                        start.reset()
                      }} />
                  )}
                  {optionsIssue && <FormAlert message={optionsIssue} />}
                  <SelectField name="generation_provider" label="Generation provider"
                    placeholder="Select a provider" value={provider?.id ?? ''} disabled={start.isPending || busy}
                    options={input.providers.map((option) => ({
                      value: option.id, label: option.configured ? option.label : `${option.label} (not configured)`,
                    }))}
                    onChange={(event) => {
                      setProviderChoice(event.target.value)
                      setDeepSeekKey('')
                      setRequestKey(undefined)
                      start.reset()
                    }}
                    error={fieldErrors(start.error).provider}
                  />
                  {provider?.id === 'deepseek' && provider.configured && (
                    <div className="grid max-w-md gap-1">
                      <SelectField name="deepseek_key_id" label="Saved DeepSeek key"
                        placeholder={savedKeys.isPending ? 'Loading keys...' : 'Select a key'}
                        options={(savedKeys.data ?? []).map((key) => ({ value: key.id, label: key.label }))}
                        value={selectedKey?.id ?? ''} disabled={start.isPending || busy}
                        error={fieldErrors(start.error).deepseek_key_id}
                        onChange={(event) => {
                          setDeepSeekKey(event.target.value)
                          setRequestKey(undefined)
                          start.reset()
                        }} />
                    </div>
                  )}
                  {provider?.configured && provider.id !== 'ollama' && (
                    <p className="text-sm text-muted-foreground">Workload inputs will be sent to {provider.id === 'deepseek' ? 'DeepSeek' : 'OpenAI'} for this run.</p>
                  )}
                  {provider && !provider.configured && (
                    <FormAlert message={provider.unavailable_reason ?? `${provider.label} is unavailable on this server.`} />
                  )}
                  {input.issues.length > 0 && (
                    <div role="alert" className="rounded-md border border-destructive p-3">
                      <h3 className="font-medium">Resolve before generating</h3>
                      <ul className="list-disc pl-5">{input.issues.map((issue) => <li key={issue}>{issue}</li>)}</ul>
                      {canViewCalendar && <Link to="/manual-schedule" search={{ term: termId }} className="mt-2 inline-block underline">Open workload calendar</Link>}
                    </div>
                  )}
                </>
              )}
            </QueryContent>
          )}
          {start.error && <FormAlert message={Object.values(fieldErrors(start.error)).join(' ') || errorMessage(start.error)} />}
          {activeRun && activeRun.id !== selectedRun && (
            <Button type="button" variant="outline" onClick={() => setRunId(activeRun.id)}>View active run</Button>
          )}
          <Button disabled={!!optionsIssue || !selectable || !provider?.configured || (provider.id === 'deepseek' && !selectedKey) || !workloadType || !preflight.isSuccess || !!preflight.data.issues.length || start.isPending || busy}
            onClick={() => {
              const key = requestKey ?? crypto.randomUUID()
              setRequestKey(key)
              start.mutate(key)
            }}>{resultVersion ? 'Regenerate unlocked assignments' : 'Generate draft'}</Button>
        </section>
      )}
      <section className="space-y-3 rounded-lg border p-4">
        <h2 className="font-semibold">Generation runs</h2>
        <QueryContent query={history} loadingLabel="Loading generation runs">
          {(items) => items.length ? (
            <SelectField name="run" label="Run" options={items.map((item) => ({
              value: item.id, label: `${item.status} · ${item.id.slice(0, 8)}`,
            }))} value={selectedRun ?? ''} onChange={(event) => setRunId(event.target.value)} />
          ) : <p>No generation runs for this term.</p>}
        </QueryContent>
        {selectedRun && (
          run.data ? (
            <>
              {run.isError && <FormAlert message="Could not refresh this run. Showing the last update." />}
              <GenerationRunDetails key={run.data.id} run={run.data} provider={providerLabels[run.data.settings?.provider ?? 'openai']} />
            </>
          ) : (
            <QueryContent query={run} loadingLabel="Loading generation status">
              {(data) => <GenerationRunDetails run={data} provider={providerLabels[data.settings?.provider ?? 'openai']} />}
            </QueryContent>
          )
        )}

      </section>
      {resultVersion !== undefined && (
        <ReviewDraft key={resultVersion} termUrl={termUrl} id={resultVersion}
          previousId={previous?.id !== resultVersion ? previous?.id : undefined}
          publishable={canPublish && !readOnly} onPublished={() => client.invalidateQueries({ queryKey: ['schedule-versions', termId] })} />
      )}
    </>
  )
}

function ReviewDraft({ termUrl, id, previousId, publishable, onPublished }: {
  termUrl: string
  id: number
  previousId?: number
  publishable: boolean
  onPublished: () => Promise<void>
}) {
  const url = `${termUrl}/schedule-versions`
  const client = useQueryClient()
  const draft = useQuery({
    queryKey: ['generation-review', termUrl, id],
    queryFn: async () => (await api.get<VersionDetail>(`${url}/${id}`)).data,
  })
  const previous = useQuery({
    queryKey: ['generation-review', termUrl, previousId],
    enabled: previousId !== undefined,
    queryFn: async () => (await api.get<VersionDetail>(`${url}/${previousId}`)).data,
  })
  const publish = useMutation({
    meta: { successMessage: 'Workload published' },
    mutationFn: () => api.post(`${url}/${id}/publish`),
    onSuccess: async () => {
      await client.invalidateQueries({ queryKey: ['generation-review', termUrl, id] })
      await onPublished()
    },
  })

  return (
    <section className="space-y-3 rounded-lg border p-4">
      <QueryContent query={draft} loadingLabel="Loading workload draft">
        {(version) => (
          <>
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="font-semibold">Version {version.version} · {version.status}</h2>
              {version.status === 'draft' && (
                <div className="flex gap-2">
                  <Button variant="outline" render={<Link to="/manual-schedule" />}>Edit workload</Button>
                  {publishable && <Button disabled={publish.isPending} onClick={async () => { if (await confirmAction('Publish workload?', 'Publish', 'Faculty will see this version in My Workload.')) publish.mutate() }}>Publish draft</Button>}
                </div>
              )}
            </div>
            {publish.error && <FormAlert message={Object.values(fieldErrors(publish.error)).join(' ') || errorMessage(publish.error)} />}
            {previousId && previous.error && <FormAlert message={errorMessage(previous.error)} />}
            {previous.data && (
              <VersionChanges current={version.snapshot.entries} previous={previous.data.snapshot.entries} version={previous.data.version} />
            )}
            <Timetable rows={version.snapshot.entries} workloads={version.snapshot.faculty_workloads} />
            <CapacityCharts members={version.snapshot.faculty_workloads.map((faculty) => ({
              id: faculty.faculty_id,
              name: faculty.faculty_name,
              teaching: faculty.teaching_assessment,
              research: faculty.research_assessment,
              teaching_unit: faculty.policy?.teaching_unit,
              research_unit: faculty.policy?.research_unit,
            }))} />
            <h3 className="font-semibold">Faculty workload</h3>
            <DataTable rows={version.snapshot.faculty_workloads} rowKey={(row) => String(row.faculty_id)} emptyMessage="No faculty workload in this draft."
              columns={[
                { key: 'faculty', header: 'Faculty', cell: (row) => row.faculty_name },
                { key: 'designation', header: 'Designation', cell: (row) => row.designation?.designation_name ?? 'Unassigned' },
                { key: 'teaching', header: 'Teaching', cell: (row) => row.teaching_assessment
                  ? <AssessmentLine title="Teaching" value={row.teaching_assessment} unit={row.policy?.teaching_unit} /> : 'Not configured' },
                { key: 'research', header: 'Research', cell: (row) => row.research_assessment
                  ? <AssessmentLine title="Research" value={row.research_assessment} unit={row.policy?.research_unit} /> : 'Not configured' },
              ]}
            />
          </>
        )}
      </QueryContent>
    </section>
  )
}

const placement = (row: TimetableRow) => [
  row.day, row.time_start, row.time_end, row.faculty?.name,
  row.course_offering?.course?.course_code, row.course_offering?.college_section?.label, row.room?.name,
].join(' · ')

function VersionChanges({ current, previous, version }: { current: TimetableRow[]; previous: TimetableRow[]; version: number }) {
  const before = new Set(previous.map(placement))
  const after = new Set(current.map(placement))
  const added = [...after].filter((item) => !before.has(item))
  const removed = [...before].filter((item) => !after.has(item))
  return (
    <details className="rounded-md border p-3">
      <summary className="cursor-pointer">Changes from version {version} · {added.length} added · {removed.length} removed</summary>
      <ul className="list-disc pl-5">
        {added.map((item) => <li key={`add:${item}`}>Added {item}</li>)}
        {removed.map((item) => <li key={`remove:${item}`}>Removed {item}</li>)}
      </ul>
    </details>
  )
}

function Timetable({ rows, workloads }: { rows: TimetableRow[]; workloads: Workload[] }) {
  const entries = rows.map((row) => ({
    id: row.id, day: row.day, start: row.time_start, end: row.time_end,
    faculty: row.faculty?.name, activity: [row.course_offering?.course?.course_code, row.course_offering?.college_section?.label].filter(Boolean).join(' · '),
    room: row.room?.name, locked: row.is_locked,
  })).concat(workloads.flatMap((faculty) => faculty.research.activities.flatMap((activity) => activity.blocks.map((block) => ({
    id: `research-${block.id}`, day: block.day as TimetableRow['day'], start: block.time_start, end: block.time_end,
    faculty: faculty.faculty_name, activity: activity.title, room: undefined, locked: false,
  })))))
  entries.sort((a, b) => scheduleDays.indexOf(a.day) - scheduleDays.indexOf(b.day) || a.start.localeCompare(b.start))

  return (
    <div className="overflow-x-auto">
      <table className="w-full border-collapse text-left text-sm [&_td]:p-2 [&_th]:p-2">
        <caption className="pb-2 text-left font-semibold">Workload draft</caption>
        <thead><tr><th>Day</th><th>Time</th><th>Activity</th><th>Faculty</th><th>Room</th></tr></thead>
        <tbody className="divide-y">
          {entries.map((entry) => (
            <tr key={entry.id}>
              <td className="capitalize">{entry.day}</td>
              <td>{entry.start.slice(0, 5)}–{entry.end.slice(0, 5)}</td>
              <td>{entry.activity}{entry.locked && ' · Locked'}</td>
              <td>{entry.faculty}</td><td>{entry.room ?? '—'}</td>
            </tr>
          ))}
        </tbody>
      </table>
      {!entries.length && <p>No workload entries.</p>}
    </div>
  )
}

function AssessmentLine({ title, value, unit }: { title: string; value: Assessment | null; unit?: string }) {
  if (!value) return null
  return (
    <p className={value.status === 'exceeded' ? 'font-medium text-amber-700 dark:text-amber-400' : undefined}>
      {title} {value.actual} / {value.limit} {unit}
      {value.status === 'exceeded' && ` · exceeds limit by ${value.excess} ${unit ?? ''}`}
    </p>
  )
}
