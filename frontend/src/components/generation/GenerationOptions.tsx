import { SelectField } from '#/components/common/SelectField'
import { Input } from '#/components/ui/input'

const days = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as const
const labels = { balanced: 'Balanced', weekday_daytime: 'Weekday daytime with rooms', compact: 'Compact week', spread: 'Spread across the week' }
type PresetName = keyof typeof labels

export type GenerationOptions = {
  days: (typeof days)[number][]
  start_time: string | null
  end_time: string | null
  max_lecture_minutes: number
  max_lab_minutes: number
  weekly_pattern: 'balanced' | 'compact' | 'spread'
  require_room: boolean
  move_research: boolean
  move_other: boolean
}
export type GenerationPresets = Record<PresetName, GenerationOptions>

export function generationOptionsIssue(options?: GenerationOptions) {
  if (!options) return
  if (!options.days.length) return 'Select at least one placement day.'
  const { start_time, end_time, max_lecture_minutes, max_lab_minutes } = options
  if ((start_time || end_time) && (!start_time || !end_time || start_time >= end_time)) {
    return 'Enter both times and make the end time later than the start time.'
  }
  if (![max_lecture_minutes, max_lab_minutes].every((value, index) =>
    Number.isInteger(value) && value >= 30 && value <= (index === 0 ? 240 : 360))) {
    return 'Enter a lecture maximum of 30 to 240 minutes and a lab maximum of 30 to 360 minutes.'
  }
}

export function GenerationOptionsFields({ presets, value, onChange, disabled, wholeTerm, allTypes }: {
  presets: GenerationPresets
  value: GenerationOptions
  onChange: (value: GenerationOptions) => void
  disabled: boolean
  wholeTerm: boolean
  allTypes: boolean
}) {
  const preset = (Object.keys(labels) as PresetName[]).find((name) => JSON.stringify(presets[name]) === JSON.stringify(value))
  const update = (changes: Partial<GenerationOptions>) => onChange({ ...value, ...changes })

  return (
    <fieldset disabled={disabled} className="space-y-3 rounded-md border p-4">
      <legend className="px-1 font-semibold">Generation settings</legend>
      <SelectField name="generation_preset" label="Preset" value={preset ?? 'custom'}
        options={[
          ...(preset ? [] : [{ value: 'custom', label: 'Custom settings' }]),
          ...Object.entries(labels).map(([value, label]) => ({ value, label })),
        ]}
        onChange={(event) => {
          const next = presets[event.target.value as PresetName]
          if (next) onChange(next)
        }} />
      <p className="text-sm text-muted-foreground">
        Placement settings apply to workload placed by this run. Locked and out-of-scope entries stay in place.
      </p>
      <fieldset className="space-y-1">
        <legend className="text-sm font-medium">Allowed days</legend>
        <div className="flex flex-wrap gap-x-4 gap-y-2">
          {days.map((day) => (
            <label key={day} className="flex items-center gap-2 text-sm capitalize">
              <input type="checkbox" checked={value.days.includes(day)}
                onChange={(event) => update({ days: days.filter((item) => item === day ? event.target.checked : value.days.includes(item)) })} />
              {day}
            </label>
          ))}
        </div>
      </fieldset>
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="grid gap-1 text-sm">Earliest start
          <Input type="time" value={value.start_time ?? ''} onChange={(event) => update({ start_time: event.target.value || null })} />
        </label>
        <label className="grid gap-1 text-sm">Latest end
          <Input type="time" value={value.end_time ?? ''} onChange={(event) => update({ end_time: event.target.value || null })} />
        </label>
        <label className="grid gap-1 text-sm">Maximum lecture block (minutes)
          <Input type="number" min={30} max={240} value={value.max_lecture_minutes || ''}
            onChange={(event) => update({ max_lecture_minutes: Number(event.target.value) })} />
        </label>
        <label className="grid gap-1 text-sm">Maximum lab block (minutes)
          <Input type="number" min={30} max={360} value={value.max_lab_minutes || ''}
            onChange={(event) => update({ max_lab_minutes: Number(event.target.value) })} />
        </label>
      </div>
      <p className="text-sm text-muted-foreground">Leave both times blank to use the term's existing availability rules.</p>
      <SelectField name="weekly_pattern" label="Faculty placement preference" value={value.weekly_pattern}
        options={[
          { value: 'balanced', label: 'Balanced' },
          { value: 'compact', label: 'Use fewer days per faculty member' },
          { value: 'spread', label: 'Spread workload across more days per faculty member' },
        ]}
        onChange={(event) => update({ weekly_pattern: event.target.value as GenerationOptions['weekly_pattern'] })} />
      <div className="grid gap-2 text-sm">
        <label className="flex items-center gap-2">
          <input type="checkbox" checked={value.require_room} onChange={(event) => update({ require_room: event.target.checked })} />
          Require an eligible room for every teaching block
        </label>
        <label className="flex items-center gap-2">
          <input type="checkbox" disabled={!wholeTerm} checked={wholeTerm && value.move_research}
            onChange={(event) => update({ move_research: event.target.checked })} />
          Allow moving existing research blocks (whole term)
        </label>
        <label className="flex items-center gap-2">
          <input type="checkbox" disabled={!wholeTerm || !allTypes} checked={wholeTerm && allTypes && value.move_other}
            onChange={(event) => update({ move_other: event.target.checked })} />
          Allow moving unlocked standalone workload (whole term, all types)
        </label>
      </div>
    </fieldset>
  )
}
