import { useState, type FormEvent } from 'react'
import { Link } from '@tanstack/react-router'
import { errorMessage, fieldErrors } from '#/lib/api'
import { loginSchema, newPasswordHint, registerSchema } from '#/lib/auth'
import { zodFieldErrors } from '#/lib/validation'
import { useAuthenticate } from '#/hooks/use-auth'
import { AuthCard } from '#/components/auth/AuthCard'
import { AuthFooterLink } from '#/components/auth/AuthFooterLink'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'

type Mode = 'login' | 'register'

const copy = {
  login: {
    title: 'Welcome back',
    description: 'Sign in to manage your campus.',
    submit: 'Sign in',
    switchText: 'New to Acadence? ',
    switchLink: 'Create an account',
    switchTo: '/register',
  },
  register: {
    title: 'Create an account',
    description: 'Get started with your Acadence account.',
    submit: 'Create account',
    switchText: 'Already have an account? ',
    switchLink: 'Sign in',
    switchTo: '/login',
  },
} as const

export function AuthForm({ mode }: { mode: Mode }) {
  const text = copy[mode]
  const isRegister = mode === 'register'
  const auth = useAuthenticate(mode)
  const [clientErrors, setClientErrors] = useState<Record<string, string>>({})

  const errors = { ...fieldErrors(auth.error), ...clientErrors }
  // 401 "Invalid credentials" and 429 "Too many attempts" have no field errors; show them as an alert.
  const formError =
    auth.error && !Object.keys(fieldErrors(auth.error)).length
      ? errorMessage(auth.error)
      : null

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const values = Object.fromEntries(new FormData(event.currentTarget)) as Record<string, string>
    const result = (isRegister ? registerSchema : loginSchema).safeParse(values)
    if (!result.success) {
      setClientErrors(zodFieldErrors(result.error))
      return
    }
    setClientErrors({})
    auth.reset()
    auth.mutate(values)
  }

  return (
    <AuthCard title={text.title} description={text.description}>
      <form onSubmit={submit} noValidate>
        <FieldGroup>
          <FormAlert message={formError} />
          {isRegister && (
            <div className="grid gap-3 sm:grid-cols-2">
              <FormField name="first_name" label="First name" autoComplete="given-name" maxLength={32} error={errors.first_name} />
              <FormField name="last_name" label="Last name" autoComplete="family-name" maxLength={32} error={errors.last_name} />
              <FormField name="middle_name" label="Middle name (optional)" autoComplete="additional-name" maxLength={32} error={errors.middle_name} />
              <FormField name="birth_date" label="Birth date (optional)" type="date" autoComplete="bday" error={errors.birth_date} />
              <div className="sm:col-span-2">
                <FormField name="major" label="Major (optional)" maxLength={255} error={errors.major} />
              </div>
            </div>
          )}
          <FormField
            name="email"
            label="Email"
            type="email"
            autoComplete="email"
            error={errors.email}
          />
          <FormField
            name="password"
            label="Password"
            type="password"
            autoComplete={isRegister ? 'new-password' : 'current-password'}
            error={errors.password}
            description={isRegister && newPasswordHint}
          />
          {isRegister && (
            <FormField
              name="password_confirmation"
              label="Confirm password"
              type="password"
              autoComplete="new-password"
              error={errors.password_confirmation}
            />
          )}
          {!isRegister && (
            <Link className="-mt-2 text-right text-sm text-muted-foreground underline" to="/forgot-password">
              Forgot password?
            </Link>
          )}
          <SubmitButton className="w-full" pending={auth.isPending} pendingLabel="Please wait…">
            {text.submit}
          </SubmitButton>
          <AuthFooterLink text={text.switchText} label={text.switchLink} to={text.switchTo} />
        </FieldGroup>
      </form>
    </AuthCard>
  )
}
