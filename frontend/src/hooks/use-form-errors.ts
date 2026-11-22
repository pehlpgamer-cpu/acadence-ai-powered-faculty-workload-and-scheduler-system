import { useState } from 'react'
import { errorMessage, fieldErrors } from '#/lib/api'

/**
 * Merges client (zod) and server (422) field errors. `formError` is for
 * failures that are not tied to a field (403, network, 500).
 */
export function useFormErrors(mutationError: unknown) {
  const [clientErrors, setClientErrors] = useState<Record<string, string>>({})
  const serverErrors = fieldErrors(mutationError)
  const hasFieldErrors = Object.keys(serverErrors).length > 0
  return {
    errors: { ...serverErrors, ...clientErrors },
    formError: mutationError && !hasFieldErrors ? errorMessage(mutationError) : null,
    setClientErrors,
  }
}
