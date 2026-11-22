import { createFileRoute, redirect } from '@tanstack/react-router'
import { getToken } from '#/lib/token'

export const Route = createFileRoute('/')({
  beforeLoad: () => {
    throw redirect({ to: getToken() ? '/buildings' : '/login' })
  },
})
