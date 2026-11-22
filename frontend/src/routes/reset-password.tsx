import { createFileRoute } from '@tanstack/react-router'
import { requireGuest, resetPasswordSearchSchema } from '#/lib/auth'
import { ResetPasswordForm } from '#/components/auth/ResetPasswordForm'

export const Route = createFileRoute('/reset-password')({
  validateSearch: resetPasswordSearchSchema,
  beforeLoad: requireGuest,
  component: ResetPasswordPage,
})

function ResetPasswordPage() {
  const { token, email } = Route.useSearch()
  return <ResetPasswordForm token={token} email={email} />
}
