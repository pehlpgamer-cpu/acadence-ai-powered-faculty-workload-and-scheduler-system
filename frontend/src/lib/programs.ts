import { queryOptions } from '@tanstack/react-query'
import { api } from '#/lib/api'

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
      (await api.get<{ data: Program[] }>('/programs', { signal, params: { sort: 'code' } })).data
        .data,
    staleTime: 5 * 60_000,
  })
