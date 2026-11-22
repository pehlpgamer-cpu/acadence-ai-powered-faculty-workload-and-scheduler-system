import { useState, type FormEvent } from 'react'
import { useNavigate } from '@tanstack/react-router'
import { errorMessage, fieldErrors } from '#/lib/api'
import { newPasswordHint, resetPasswordSchema } from '#/lib/auth'
import { formText, zodFieldErrors } from '#/lib/validation'
import { useResetPassword } from '#/hooks/use-password-reset'
import { AuthCard } from '#/components/auth/AuthCard'
import { AuthFooterLink } from '#/components/auth/AuthFooterLink'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'

type Props = { token: string; email: string }

/** Opened from the emailed link; a successful reset signs out every device, so go to sign-in. */
export function ResetPasswordForm({ token, email }: Props) {
  const navigate = useNavigate()
  const reset = useResetPassword()
  const [clientErrors, setClientErrors] = useState<Record<string, string>>({})
  const errors = { ...fieldErrors(reset.error), ...clientErrors }
  const formError =
    clientErrors.token ??
    (reset.error && !Object.keys(fieldErrors(reset.error)).length ? errorMessage(reset.error) : null)

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    const result = resetPasswordSchema.safeParse({
      token,
      email: formText(form, 'email'),
      // Passwords are taken exactly as typed: no trimming.
      password: String(form.get('password') ?? ''),
      password_confirmation: String(form.get('password_confirmation') ?? ''),
    })
    if (!result.success) {
      setClientErrors(zodFieldErrors(result.error))
      return
    }
    setClientErrors({})
    reset.mutate(result.data, { onSuccess: () => navigate({ to: '/login' }) })
  }

  return (
    <AuthCard title="Choose a new password" description="Every signed-in device will be signed out.">
      <form onSubmit={submit} noValidate>
        <FieldGroup>
          <FormAlert message={formError} />
          <FormField name="email" label="Email" type="email" autoComplete="email" defaultValue={email} error={errors.email} />
          <FormField
            name="password"
            label="New password"
            type="password"
            autoComplete="new-password"
            description={newPasswordHint}
            error={errors.password}
          />
          <FormField
            name="password_confirmation"
            label="Confirm new password"
            type="password"
            autoComplete="new-password"
            error={errors.password_confirmation}
          />
          <SubmitButton className="w-full" pending={reset.isPending} pendingLabel="Saving…">
            Reset password
          </SubmitButton>
          <AuthFooterLink text="Link expired? " label="Request a new one" to="/forgot-password" />
        </FieldGroup>
      </form>
    </AuthCard>
  )
}
