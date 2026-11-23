import { useEffect, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { api } from '#/lib/api'

export function useWorkloadPreview<T>(url: string, payload: object | null) {
  const key = payload ? JSON.stringify(payload) : ''
  const [settled, setSettled] = useState('')
  useEffect(() => {
    setSettled('')
    const timer = setTimeout(() => setSettled(key), 350)
    return () => clearTimeout(timer)
  }, [key, url])
  const enabled = !!key && settled === key
  const query = useQuery({
    queryKey: ['workload-preview', url, key],
    enabled,
    retry: false,
    gcTime: 0,
    queryFn: async ({ signal }) =>
      (await api.post<T>(url, JSON.parse(key), { signal })).data,
  })
  return {
    data: enabled ? query.data : undefined,
    error: enabled ? query.error : null,
    ready: enabled && query.isSuccess && !query.isFetching,
    checking: !!key && (!enabled || query.isFetching),
    retry: query.refetch,
  }
}
