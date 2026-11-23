import { useId } from 'react'
import {
  Combobox,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
} from '#/components/ui/combobox'

export type FilterOption = { value: string; label: string }

export function SearchFilter({
  label,
  value,
  options,
  onChange,
  placeholder = 'All',
  clearable = true,
}: {
  label: string
  value: string
  options: FilterOption[]
  onChange: (value: string) => void
  placeholder?: string
  clearable?: boolean
}) {
  const id = useId()
  return (
    <div className="grid min-w-44 gap-1">
      <label htmlFor={id} className="text-sm font-medium">
        {label}
      </label>
      <Combobox
        items={options}
        value={options.find((option) => option.value === value) ?? null}
        itemToStringLabel={(option) => option.label}
        isItemEqualToValue={(option, selected) =>
          option.value === selected.value
        }
        onValueChange={(option) => onChange(option?.value ?? '')}
      >
        <ComboboxInput
          id={id}
          placeholder={placeholder}
          showClear={clearable}
        />
        <ComboboxContent>
          <ComboboxEmpty>No matches</ComboboxEmpty>
          <ComboboxList>
            {(option: FilterOption) => (
              <ComboboxItem key={option.value} value={option}>
                {option.label}
              </ComboboxItem>
            )}
          </ComboboxList>
        </ComboboxContent>
      </Combobox>
    </div>
  )
}
