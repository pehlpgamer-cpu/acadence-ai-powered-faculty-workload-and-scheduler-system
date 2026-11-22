import { createFileRoute } from '@tanstack/react-router'
import { requireAuth } from '#/lib/auth'
import { AppShell } from '#/components/AppShell'

/** Pathless layout: every child route needs a signed-in user. */
export const Route = createFileRoute('/_app')({
  beforeLoad: async ({ context }) => ({
    user: await requireAuth(context.queryClient),
  }),
  component: AppShell,
})
