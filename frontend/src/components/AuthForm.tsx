import { useState, type FormEvent } from 'react'
import { Link } from '@tanstack/react-router'
import { errorMessage, fieldErrors } from '#/lib/api'
import { loginSchema, registerSchema } from '#/lib/auth'
import { zodFieldErrors } from '#/lib/validation'
import { useAuthenticate } from '#/hooks/use-auth'
import { Brand } from '#/components/common/Brand'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '#/components/ui/card'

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
  // 401 "Invalid credentials" has no field errors; show it as a form alert.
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
    <main className="flex min-h-screen items-center justify-center bg-muted/40 p-4">
      <div className="w-full max-w-md">
        <Brand className="mb-8 justify-center text-xl" />
        <Card>
          <CardHeader>
            <CardTitle className="text-2xl">{text.title}</CardTitle>
            <CardDescription>{text.description}</CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={submit} noValidate>
              <FieldGroup>
                <FormAlert message={formError} />
                {isRegister && (
                  <FormField name="name" label="Name" autoComplete="name" error={errors.name} />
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
                  description={
                    isRegister &&
                    '15–64 characters, with uppercase, lowercase, a number and a symbol.'
                  }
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
                <SubmitButton className="w-full" pending={auth.isPending} pendingLabel="Please wait…">
                  {text.submit}
                </SubmitButton>
                <p className="text-center text-sm text-muted-foreground">
                  {text.switchText}
                  <Link className="font-medium text-foreground underline" to={text.switchTo}>
                    {text.switchLink}
                  </Link>
                </p>
              </FieldGroup>
            </form>
          </CardContent>
        </Card>
      </div>
    </main>
  )
}
