import type { ReactNode } from 'react'
import type { UseQueryResult } from '@tanstack/react-query'
import { errorMessage } from '#/lib/api'
import { FormAlert } from '#/components/common/FormAlert'
import { Skeleton } from '#/components/ui/skeleton'

export function ListSkeleton({ label, rows = 3 }: { label: string; rows?: number }) {
  return (
    <div className="space-y-2" role="status" aria-label={label}>
      {Array.from({ length: rows }, (_, i) => (
        <Skeleton key={i} className="h-10 w-full" />
      ))}
    </div>
  )
}

type Props<T> = {
  query: UseQueryResult<T, Error>
  loadingLabel: string
  children: (data: T) => ReactNode
}

/** Loading skeleton, then error alert or the data. */
export function QueryContent<T>({ query, loadingLabel, children }: Props<T>) {
  if (query.isPending) return <ListSkeleton label={loadingLabel} />
  if (query.isError) return <FormAlert message={errorMessage(query.error)} />
  return children(query.data)
}
