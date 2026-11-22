import type { SelectOption } from '#/components/common/SelectField'
import { NativeSelect, NativeSelectOption } from '#/components/ui/native-select'

type Props = {
  label: string
  value: string
  options: SelectOption[]
  /** Label of the "no filter" option. */
  allLabel: string
  onValueChange: (value: string) => void
}

/** Compact toolbar filter; the empty value means "all". */
export function FilterSelect({ label, value, options, allLabel, onValueChange }: Props) {
  return (
    <NativeSelect aria-label={label} value={value} onChange={(e) => onValueChange(e.target.value)}>
      <NativeSelectOption value="">{allLabel}</NativeSelectOption>
      {options.map((option) => (
        <NativeSelectOption key={option.value} value={option.value}>
          {option.label}
        </NativeSelectOption>
      ))}
    </NativeSelect>
  )
}
