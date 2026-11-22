import type { z } from 'zod'

/** Zod issues → { field: first message }, same shape as fieldErrors(). */
export function zodFieldErrors(error: z.ZodError): Record<string, string> {
  const out: Record<string, string> = {}
  for (const issue of error.issues) {
    const key = String(issue.path[0] ?? 'form')
    out[key] ??= issue.message
  }
  return out
}

/** Trimmed text from a form field ('' when missing). */
export const formText = (form: FormData, key: string) => String(form.get(key) ?? '').trim()

/** Number from a form field; NaN when empty so zod reports a type error. */
export function formNumber(form: FormData, key: string) {
  const raw = formText(form, key)
  return raw === '' ? Number.NaN : Number(raw)
}

