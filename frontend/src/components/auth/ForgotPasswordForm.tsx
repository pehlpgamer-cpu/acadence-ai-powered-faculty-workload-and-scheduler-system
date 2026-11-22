import { useState, type FormEvent } from 'react'
import { CheckCircle } from '@phosphor-icons/react'
import { errorMessage, fieldErrors } from '#/lib/api'
import { forgotPasswordSchema } from '#/lib/auth'
import { formText, zodFieldErrors } from '#/lib/validation'
import { useForgotPassword } from '#/hooks/use-password-reset'
import { AuthCard } from '#/components/auth/AuthCard'
import { AuthFooterLink } from '#/components/auth/AuthFooterLink'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { Alert, AlertDescription } from '#/components/ui/alert'
import { FieldGroup } from '#/components/ui/field'

/** Asks for a reset link. The answer is the same whether or not the email exists. */
export function ForgotPasswordForm() {
  const request = useForgotPassword()
  const [clientErrors, setClientErrors] = useState<Record<string, string>>({})
  const errors = { ...fieldErrors(request.error), ...clientErrors }
  const formError = request.error && !Object.keys(fieldErrors(request.error)).length ? errorMessage(request.error) : null

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const result = forgotPasswordSchema.safeParse({ email: formText(new FormData(event.currentTarget), 'email') })
    if (!result.success) {
      setClientErrors(zodFieldErrors(result.error))
      return
    }
    setClientErrors({})
    request.mutate(result.data.email)
  }

  return (
    <AuthCard title="Reset your password" description="We will email you a link to choose a new password.">
      <form onSubmit={submit} noValidate>
        <FieldGroup>
          <FormAlert message={formError} />
          {request.isSuccess && (
            <Alert>
              <CheckCircle />
              <AlertDescription>{request.data}</AlertDescription>
            </Alert>
          )}
          <FormField name="email" label="Email" type="email" autoComplete="email" error={errors.email} />
          <SubmitButton className="w-full" pending={request.isPending} pendingLabel="Sending…">
            Send reset link
          </SubmitButton>
          <AuthFooterLink text="Remembered it? " label="Sign in" to="/login" />
        </FieldGroup>
      </form>
    </AuthCard>
  )
}
