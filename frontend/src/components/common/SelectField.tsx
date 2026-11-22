import type { ComponentProps, ReactNode } from 'react'
import { cn } from '#/lib/utils'
import { Field, FieldDescription, FieldError, FieldLabel } from '#/components/ui/field'
import { NativeSelect, NativeSelectOption } from '#/components/ui/native-select'

export type SelectOption = { value: string; label: string }

type Props = Omit<ComponentProps<typeof NativeSelect>, 'children'> & {
  name: string
  label: ReactNode
  options: SelectOption[]
  /** Empty first option, e.g. "Pick a course". */
  placeholder?: string
  error?: string
  description?: ReactNode
}

/** Label + native select + description + error; works with FormData forms. */
export function SelectField({
  id,
  name,
  label,
  options,
  placeholder,
  error,
  description,
  className,
  ...select
}: Props) {
  const selectId = id ?? name
  const errorId = `${selectId}-error`
  return (
    <Field data-invalid={!!error}>
      <FieldLabel htmlFor={selectId}>{label}</FieldLabel>
      <NativeSelect
        id={selectId}
        name={name}
        className={cn('w-full', className)}
        aria-invalid={!!error}
        aria-describedby={error ? errorId : undefined}
        {...select}
      >
        {placeholder !== undefined && <NativeSelectOption value="">{placeholder}</NativeSelectOption>}
        {options.map((option) => (
          <NativeSelectOption key={option.value} value={option.value}>
            {option.label}
          </NativeSelectOption>
        ))}
      </NativeSelect>
      {description && !error && <FieldDescription>{description}</FieldDescription>}
      {error && <FieldError id={errorId}>{error}</FieldError>}
    </Field>
  )
}
