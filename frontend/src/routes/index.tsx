import { createFileRoute, redirect } from '@tanstack/react-router'
export const Route = createFileRoute('/')({
  beforeLoad: () => {
    throw redirect({
      to: sessionStorage.getItem('token') ? '/buildings' : '/login',
    })
  },
})
