import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from '@tanstack/react-router'
import { useMutation } from '@tanstack/react-query'
import { Buildings } from '@phosphor-icons/react'
import { z } from 'zod'
import { api, errorMessage } from '#/lib/api'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { Label } from '#/components/ui/label'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '#/components/ui/card'
import { Alert, AlertDescription } from '#/components/ui/alert'

export function AuthForm({ register = false }: { register?: boolean }) {
  const navigate = useNavigate()
  const [error, setError] = useState('')
  const mutation = useMutation({
    mutationFn: async (values: Record<string, string>) =>
      (await api.post(`/auth/${register ? 'register' : 'login'}`, values)).data,
    onSuccess: (data) => {
      sessionStorage.setItem('token', data.data.access_token)
      navigate({ to: '/buildings' })
    },
    onError: (e) => setError(errorMessage(e)),
  })
  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const values = Object.fromEntries(
      new FormData(event.currentTarget),
    ) as Record<string, string>
    const schema = register
      ? z
          .object({
            name: z.string().trim().min(1, 'Name is required').max(255),
            email: z.email('Enter a valid email'),
            password: z
              .string()
              .min(15, 'Password must be 15–64 characters')
              .max(64)
              .regex(/[a-z]/, 'Password needs a lowercase letter')
              .regex(/[A-Z]/, 'Password needs an uppercase letter')
              .regex(/[0-9]/, 'Password needs a number')
              .regex(/[^a-zA-Z0-9]/, 'Password needs a symbol'),
            password_confirmation: z.string(),
          })
          .refine((v) => v.password === v.password_confirmation, {
            message: 'Passwords do not match',
          })
      : z.object({
          email: z.email('Enter a valid email'),
          password: z.string().min(1, 'Password is required'),
        })
    const result = schema.safeParse(values)
    if (!result.success) {
      setError(result.error.issues[0].message)
      return
    }
    setError('')
    mutation.mutate(values)
  }
  return (
    <main className="flex min-h-screen items-center justify-center bg-muted/40 p-4">
      <div className="w-full max-w-md">
        <div className="mb-8 flex items-center justify-center gap-2 text-xl font-semibold">
          <Buildings size={28} weight="duotone" /> Acadence
        </div>
        <Card>
          <CardHeader>
            <CardTitle className="text-2xl">
              {register ? 'Create an account' : 'Welcome back'}
            </CardTitle>
            <CardDescription>
              {register
                ? 'Get started with your Acadence account.'
                : 'Sign in to manage your campus buildings.'}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={submit} className="space-y-4" noValidate>
              {error && (
                <Alert variant="destructive" role="alert">
                  <AlertDescription>{error}</AlertDescription>
                </Alert>
              )}
              {register && (
                <div className="space-y-2">
                  <Label htmlFor="name">Name</Label>
                  <Input id="name" name="name" autoComplete="name" />
                </div>
              )}
              <div className="space-y-2">
                <Label htmlFor="email">Email</Label>
                <Input
                  id="email"
                  name="email"
                  type="email"
                  autoComplete="email"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="password">Password</Label>
                <Input
                  id="password"
                  name="password"
                  type="password"
                  autoComplete={register ? 'new-password' : 'current-password'}
                />
                {register && (
                  <p className="text-xs text-muted-foreground">
                    15–64 characters, with uppercase, lowercase, a number and a
                    symbol.
                  </p>
                )}
              </div>
              {register && (
                <div className="space-y-2">
                  <Label htmlFor="password_confirmation">
                    Confirm password
                  </Label>
                  <Input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autoComplete="new-password"
                  />
                </div>
              )}
              <Button
                type="submit"
                className="w-full"
                disabled={mutation.isPending}
              >
                {mutation.isPending
                  ? 'Please wait…'
                  : register
                    ? 'Create account'
                    : 'Sign in'}
              </Button>
              <p className="text-center text-sm text-muted-foreground">
                {register ? 'Already have an account? ' : 'New to Acadence? '}
                <Link
                  className="font-medium text-foreground underline"
                  to={register ? '/login' : '/register'}
                >
                  {register ? 'Sign in' : 'Create an account'}
                </Link>
              </p>
            </form>
          </CardContent>
        </Card>
      </div>
    </main>
  )
}
