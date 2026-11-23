import { queryOptions } from '@tanstack/react-query'
import { api } from '#/lib/api'

export type AcademicTermStatus = 'active' | 'archived'
export type Semester = 1 | 2 | 3

/** Row from AcademicTermController@index (Laravel paginator item). */
export type AcademicTerm = {
  id: string
  academic_year: string
  semester: Semester
  start_date: string
  end_date: string
  status: AcademicTermStatus
  archived_at: string | null
}

type AcademicTermPage = { data: AcademicTerm[]; last_page: number }

/** Shared by terms and the course catalog (3 = summer). */
export const semesterLabels: Record<Semester, string> = {
  1: '1st Semester',
  2: '2nd Semester',
  3: 'Summer',
}

export const termLabel = (term: AcademicTerm) =>
  `${term.academic_year} · ${semesterLabels[term.semester]}`

/** Selected term when the URL has none: newest active term, else newest term. */
export const defaultTerm = (terms: AcademicTerm[]) =>
  terms.find((t) => t.status === 'active') ?? terms.at(0)

export const academicTermKeys = {
  all: ['academic-terms'] as const,
  list: () => [...academicTermKeys.all, 'list'] as const,
}

export const academicTermsQueryOptions = () =>
  queryOptions({
    queryKey: academicTermKeys.list(),
    queryFn: async ({ signal }) => {
      const terms: AcademicTerm[] = []
      for (let page = 1; ; page++) {
        const { data } = await api.get<AcademicTermPage>('/academic-terms', {
          signal,
          params: { page, sort: '-start_date' },
        })
        terms.push(...data.data)
        if (page >= (data.last_page ?? 1)) return terms
      }
    },
    staleTime: 5 * 60_000,
  })
