import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { z } from 'zod'
import { api } from '#/lib/api'

export const collegeYears = [1, 2, 3, 4] as const
export type CollegeYear = (typeof collegeYears)[number]

/** Row from CollegeSectionController@index. `label` is built server-side, e.g. "BSIT 3-F3". */
export type CollegeSection = {
  id: string
  academic_term_id: string
  program_id: string
  label: string
  college_year: CollegeYear
  section_number: number
  section_code: string
  student_quantity: number
}

export type CollegeSectionPage = {
  data: CollegeSection[]
  current_page: number
  last_page: number
  total: number
}

// Mirrors Store/ReplaceCollegeSectionRequest rules.
export const collegeSectionSchema = z.object({
  academic_term_id: z.uuid('Pick an academic term'),
  program_id: z.uuid('Pick a program'),
  college_year: z.union(collegeYears.map((y) => z.literal(y)), 'Pick a year level'),
  section_number: z.number('Enter a number').int().min(1).max(99),
  section_code: z
    .string()
    .trim()
    .toUpperCase()
    .min(1, 'Section code is required')
    .max(8, 'Max 8 characters')
    .regex(/^[A-Z0-9]+$/, 'Letters and digits only'),
  student_quantity: z.number('Enter a number').int().min(0, 'Cannot be negative').max(1000),
})
export type CollegeSectionInput = z.output<typeof collegeSectionSchema>

/** Sections are always listed per term; pick one, several (ids), or a whole year. */
export type CollegeSectionFilters = {
  termId: string
  page?: number
  programId?: string
  years?: CollegeYear[]
  ids?: string[]
  search?: string
}

export const collegeSectionKeys = {
  all: ['college-sections'] as const,
  list: (f: CollegeSectionFilters) => [...collegeSectionKeys.all, 'list', f] as const,
}

const joined = (values?: readonly (string | number)[]) =>
  values?.length ? values.join(',') : undefined

export const collegeSectionsQueryOptions = (filters: CollegeSectionFilters) =>
  queryOptions({
    queryKey: collegeSectionKeys.list(filters),
    queryFn: async ({ signal }) =>
      (
        await api.get<CollegeSectionPage>('/college-sections', {
          signal,
          params: {
            page: filters.page,
            'filter[academic_term_id]': filters.termId,
            'filter[program_id]': filters.programId,
            'filter[college_year]': joined(filters.years),
            'filter[id]': joined(filters.ids),
            'filter[search]': filters.search || undefined,
          },
        })
      ).data,
    placeholderData: keepPreviousData,
  })

export const collegeSectionApi = {
  create: (input: CollegeSectionInput) => api.post('/college-sections', input),
  update: (id: string, input: Partial<CollegeSectionInput>) =>
    api.patch(`/college-sections/${id}`, input),
  replace: (id: string, input: CollegeSectionInput) => api.put(`/college-sections/${id}`, input),
  remove: (id: string) => api.delete(`/college-sections/${id}`),
}
