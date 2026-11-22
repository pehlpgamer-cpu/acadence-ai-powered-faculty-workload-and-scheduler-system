import { createFileRoute } from '@tanstack/react-router'
import { requireGuest } from '#/lib/auth'
import { AuthForm } from '#/components/AuthForm'

export const Route = createFileRoute('/register')({
  beforeLoad: requireGuest,
  component: () => <AuthForm mode="register" />,
})
