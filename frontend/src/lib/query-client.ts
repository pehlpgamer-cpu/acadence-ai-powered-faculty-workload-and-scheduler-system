import { MutationCache, QueryClient } from '@tanstack/react-query'
import { errorMessage, fieldErrors, httpStatus } from '#/lib/api'
import { notifyAction } from '#/lib/alerts'

// 4xx answers will not change on retry; only retry network/5xx failures.
export const queryClient = new QueryClient({
  mutationCache: new MutationCache({
    onSuccess: (_data, _variables, _context, mutation) => {
      if (mutation.meta?.successMessage === false) return
      const message = mutation.meta?.successMessage
      notifyAction(
        typeof message === 'string' ? message : 'Action completed',
        'success',
      )
    },
    onError: (error, _variables, _context, mutation) => {
      const fieldIssues = Object.values(fieldErrors(error))
      if (fieldIssues.length > 0 && !mutation.meta?.notifyValidation) return
      if (httpStatus(error) === 401) return
      notifyAction(fieldIssues[0] ?? errorMessage(error), 'error')
    },
  }),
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
