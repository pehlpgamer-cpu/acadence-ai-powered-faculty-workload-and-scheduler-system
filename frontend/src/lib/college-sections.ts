import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { z } from 'zod'
import { api, PICKER_PAGE_SIZE, type Page } from '#/lib/api'
import { collegeYears, type CollegeYear } from '#/lib/courses'
import { formNumber, formText } from '#/lib/validation'

export { collegeYears, type CollegeYear }

/** Row from CollegeSectionController@index. `label` is built server-side, e.g. "BSIT 3-F3". */
export type CollegeSection = {
  id: string
  academic_term_id: string
  program_id: string
  curriculum_version_id: string | null
  curriculum_version?: { id: string; name: string; version: number; status: string } | null
  label: string
  college_year: CollegeYear
  section_number: number
  section_code: string
  student_quantity: number
}

export type CollegeSectionPage = Page<CollegeSection>

// Mirrors App\Http\Concerns\ValidatesSectionIdentity. The term comes from the header.
export const collegeSectionSchema = z.object({
  program_id: z.uuid('Pick a program'),
  curriculum_version_id: z.uuid('Pick a curriculum version'),
  college_year: z.literal(collegeYears, 'Pick a year level'),
  section_number: z.number('Enter a number').int('Whole numbers only').min(1, 'Min 1').max(99, 'Max 99'),
  section_code: z
    .string()
    .trim()
    .toUpperCase()
    .min(1, 'Section code is required')
    .max(8, 'Max 8 characters')
    .regex(/^[A-Z0-9]+$/, 'Letters and digits only'),
  student_quantity: z
    .number('Enter a number')
    .int('Whole numbers only')
    .min(0, 'Cannot be negative')
    .max(1000, 'Max 1000'),
})
export type CollegeSectionInput = z.output<typeof collegeSectionSchema>

export function parseCollegeSectionForm(form: FormData) {
  return collegeSectionSchema.safeParse({
    program_id: formText(form, 'program_id'),
    curriculum_version_id: formText(form, 'curriculum_version_id'),
    college_year: formNumber(form, 'college_year'),
    section_number: formNumber(form, 'section_number'),
    section_code: formText(form, 'section_code'),
    student_quantity: formNumber(form, 'student_quantity'),
  })
}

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
  options: (termId: string) => [...collegeSectionKeys.all, 'options', termId] as const,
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

/** Every section of a term (up to 100) for pickers. */
export const collegeSectionOptionsQueryOptions = (termId: string) =>
  queryOptions({
    queryKey: collegeSectionKeys.options(termId),
    queryFn: async ({ signal }) =>
      (
        await api.get<CollegeSectionPage>('/college-sections', {
          signal,
          params: { 'filter[academic_term_id]': termId, per_page: PICKER_PAGE_SIZE },
        })
      ).data.data,
    staleTime: 60_000,
  })

export const collegeSectionApi = {
  create: (termId: string, input: CollegeSectionInput) =>
    api.post('/college-sections', { academic_term_id: termId, ...input }),
  update: (id: string, input: CollegeSectionInput) => api.patch(`/college-sections/${id}`, input),
  remove: (id: string) => api.delete(`/college-sections/${id}`),
}
