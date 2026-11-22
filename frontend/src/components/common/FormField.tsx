import type { ComponentProps, ReactNode } from 'react'
import { Field, FieldDescription, FieldError, FieldLabel } from '#/components/ui/field'
import { Input } from '#/components/ui/input'

type Props = ComponentProps<typeof Input> & {
  name: string
  label: ReactNode
  error?: string
  description?: ReactNode
}

/** Label + input + description + error, wired for a11y. */
export function FormField({ id, name, label, error, description, ...input }: Props) {
  const inputId = id ?? name
  const errorId = `${inputId}-error`
  return (
    <Field data-invalid={!!error}>
      <FieldLabel htmlFor={inputId}>{label}</FieldLabel>
      <Input
        id={inputId}
        name={name}
        aria-invalid={!!error}
        aria-describedby={error ? errorId : undefined}
        {...input}
      />
      {description && !error && <FieldDescription>{description}</FieldDescription>}
      {error && <FieldError id={errorId}>{error}</FieldError>}
    </Field>
  )
}
