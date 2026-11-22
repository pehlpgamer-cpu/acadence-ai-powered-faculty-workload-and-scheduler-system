import { QueryClient } from '@tanstack/react-query'
import { httpStatus } from '#/lib/api'

// 4xx answers will not change on retry; only retry network/5xx failures.
export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000,
      retry: (count, error) => {
        const status = httpStatus(error)
        if (status && status < 500) return false
        return count < 2
      },
    },
  },
})
