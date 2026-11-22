import type { FormEvent } from 'react'
import type { UseMutationResult } from '@tanstack/react-query'
import type { z } from 'zod'
import { zodFieldErrors } from '#/lib/validation'
import { useFormErrors } from '#/hooks/use-form-errors'

type Parsed<T> = { success: true; data: T } | { success: false; error: z.ZodError }

/**
 * FormData form → zod parse → mutation. Returns merged field errors (client
 * and 422), a form-level error, and the submit handler.
 */
export function useFormSubmit<T>(
  mutation: Pick<UseMutationResult<unknown, Error, T>, 'mutate' | 'error'>,
  parse: (form: FormData) => Parsed<T>,
  onSaved: () => void,
) {
  const { errors, formError, setClientErrors } = useFormErrors(mutation.error)

  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const parsed = parse(new FormData(event.currentTarget))
    if (!parsed.success) {
      setClientErrors(zodFieldErrors(parsed.error))
      return
    }
    setClientErrors({})
    mutation.mutate(parsed.data, { onSuccess: onSaved })
  }

  return { errors, formError, onSubmit }
}
