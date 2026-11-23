import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { z } from 'zod'
import { api, type Page } from '#/lib/api'
import type { CollegeSection } from '#/lib/college-sections'
import type { CollegeYear, Course } from '#/lib/courses'
import { formText } from '#/lib/validation'

/**
 * Row from CourseOfferingController@index: one course taught to one section in
 * one term. Minute totals are per offering, so sections never mix.
 */
export type CourseOffering = {
  id: string
  academic_term_id: string
  course_id: string
  college_section_id: string
  required_room_type_id: string | null
  exception_reason: string | null
  /** Weekly lecture + laboratory minutes the course requires. */
  required_minutes: number
  /** Weekly minutes already scheduled for this offering. */
  scheduled_minutes: number
  course: Course
  college_section: CollegeSection
}

/** e.g. "IT 301 for BSIT 3-F1" */
export const offeringLabel = (o: Pick<CourseOffering, 'course' | 'college_section'>) =>
  `${o.course.course_code} for ${o.college_section.label}`

// Mirrors App\Http\Concerns\ValidatesCourseOffering. The term comes from the header.
export const courseOfferingSchema = z.object({
  course_id: z.uuid('Pick a course'),
  college_section_id: z.uuid('Pick a section'),
  required_room_type_id: z.uuid().nullable(),
  exception_reason: z.string().trim().max(500).nullable(),
})
export type CourseOfferingInput = z.output<typeof courseOfferingSchema>

export function parseCourseOfferingForm(form: FormData) {
  return courseOfferingSchema.safeParse({
    course_id: formText(form, 'course_id'),
    college_section_id: formText(form, 'college_section_id'),
    required_room_type_id: formText(form, 'required_room_type_id') || null,
    exception_reason: formText(form, 'exception_reason').trim() || null,
  })
}

export type CourseOfferingFilters = {
  termId: string
  page: number
  search: string
  year?: CollegeYear
}

export const courseOfferingKeys = {
  all: ['course-offerings'] as const,
  list: (f: CourseOfferingFilters) => [...courseOfferingKeys.all, 'list', f] as const,
}

export const courseOfferingsQueryOptions = (filters: CourseOfferingFilters) =>
  queryOptions({
    queryKey: courseOfferingKeys.list(filters),
    queryFn: async ({ signal }) =>
      (
        await api.get<Page<CourseOffering>>('/course-offerings', {
          signal,
          params: {
            page: filters.page,
            'filter[academic_term_id]': filters.termId,
            'filter[college_year]': filters.year,
            'filter[search]': filters.search || undefined,
          },
        })
      ).data,
    placeholderData: keepPreviousData,
  })

export const courseOfferingApi = {
  create: (termId: string, input: CourseOfferingInput) =>
    api.post('/course-offerings', { academic_term_id: termId, ...input }),
  update: (id: string, input: CourseOfferingInput) => api.patch(`/course-offerings/${id}`, input),
  remove: (id: string) => api.delete(`/course-offerings/${id}`),
}
