import { queryOptions } from '@tanstack/react-query'
import { api, PICKER_PAGE_SIZE, type Page } from '#/lib/api'

/** Row from ProgramController@index, e.g. { code: 'BSIT' }. */
export type Program = { id: string; code: string; name: string }

export const programKeys = {
  all: ['programs'] as const,
  list: () => [...programKeys.all, 'list'] as const,
}

export const programsQueryOptions = () =>
  queryOptions({
    queryKey: programKeys.list(),
    queryFn: async ({ signal }) =>
      (
        await api.get<Page<Program>>('/programs', {
          signal,
          params: { sort: 'code', per_page: PICKER_PAGE_SIZE },
        })
      ).data.data,
    staleTime: 5 * 60_000,
  })
