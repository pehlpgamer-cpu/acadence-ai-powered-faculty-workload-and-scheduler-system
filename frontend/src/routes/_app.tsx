import { createFileRoute, retainSearchParams } from '@tanstack/react-router'
import { z } from 'zod'
import { requireAuth } from '#/lib/auth'
import { AppShell } from '#/components/AppShell'

const appSearchSchema = z.object({
  // Selected academic term; invalid values fall back to the default term.
  term: z.uuid().optional().catch(undefined),
})

/** Pathless layout: every child route needs a signed-in user. */
export const Route = createFileRoute('/_app')({
  validateSearch: appSearchSchema,
  // Keep ?term= across sidebar links and page-level search updates.
  search: { middlewares: [retainSearchParams(['term'])] },
  beforeLoad: async ({ context }) => ({
    user: await requireAuth(context.queryClient),
  }),
  component: AppShell,
})
