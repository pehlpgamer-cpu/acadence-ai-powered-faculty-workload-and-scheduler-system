import { createFileRoute } from '@tanstack/react-router'
import { requireGuest } from '#/lib/auth'
import { ForgotPasswordForm } from '#/components/auth/ForgotPasswordForm'

export const Route = createFileRoute('/forgot-password')({
  beforeLoad: requireGuest,
  component: ForgotPasswordForm,
})
