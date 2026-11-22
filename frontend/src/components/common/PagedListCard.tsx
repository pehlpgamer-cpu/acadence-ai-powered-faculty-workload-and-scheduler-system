import type { ReactNode } from 'react'
import type { UseQueryResult } from '@tanstack/react-query'
import type { Page } from '#/lib/api'
import { Pager } from '#/components/common/Pager'
import { QueryContent } from '#/components/common/QueryContent'
import { Card, CardContent } from '#/components/ui/card'

type Props<T> = {
  query: UseQueryResult<Page<T>, Error>
  /** Plural noun for the pager and loading label, e.g. "courses". */
  noun: string
  toolbar?: ReactNode
  onPageChange: (page: number) => void
  children: (rows: T[]) => ReactNode
}

/** Card with a toolbar (search/filters), paged content and a pager. */
export function PagedListCard<T>({ query, noun, toolbar, onPageChange, children }: Props<T>) {
  return (
    <Card>
      <CardContent className="space-y-5">
        {toolbar && <div className="flex flex-wrap items-end gap-3">{toolbar}</div>}
        <QueryContent query={query} loadingLabel={`Loading ${noun}`}>
          {(page) => (
            <>
              {children(page.data)}
              <Pager
                page={page.current_page}
                lastPage={page.last_page}
                total={page.total}
                noun={noun}
                disabled={query.isFetching}
                onPageChange={onPageChange}
              />
            </>
          )}
        </QueryContent>
      </CardContent>
    </Card>
  )
}
