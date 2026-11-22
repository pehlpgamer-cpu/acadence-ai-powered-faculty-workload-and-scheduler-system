import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { z } from 'zod'
import { api, PICKER_PAGE_SIZE, type Page } from '#/lib/api'
import { semesterLabels, type Semester } from '#/lib/academic-terms'
import { hoursToMinutes } from '#/lib/duration'
import { formNumber, formText } from '#/lib/validation'

export const collegeYears = [1, 2, 3, 4] as const
export type CollegeYear = (typeof collegeYears)[number]

/** Row from CourseController@index. Contact time is whole minutes per week. */
export type Course = {
  id: string
  course_code: string
  course_description: string
  lecture_minutes: number
  laboratory_minutes: number
  /** lecture + laboratory, computed by the API */
  weekly_minutes: number
  total_minutes: number
  units: number
  semester: Semester
  college_year: CollegeYear
}

const hours = (label: string, max: number) =>
  z
    .number(`${label} must be a number`)
    .min(0, 'Cannot be negative')
    .max(max, `Max ${max} hours`)
    .transform(hoursToMinutes)

// Mirrors App\Http\Concerns\ValidatesCourse. The form edits hours; the API stores minutes.
export const courseSchema = z.object({
  course_code: z
    .string()
    .trim()
    .toUpperCase()
    .min(1, 'Code is required')
    .max(32, 'Max 32 characters')
    .regex(/^[A-Z0-9][A-Z0-9 -]*$/, 'Letters, digits, spaces or dashes, e.g. IT 301'),
  course_description: z
    .string()
    .trim()
    .min(1, 'Description is required')
    .max(255, 'Max 255 characters'),
  units: z.number('Units must be a number').int('Whole units only').min(0).max(12, 'Max 12 units'),
  lecture_minutes: hours('Lecture hours', 50),
  laboratory_minutes: hours('Laboratory hours', 50),
  total_minutes: hours('Total hours', 1000),
  semester: z.literal([1, 2, 3], 'Pick a semester'),
  college_year: z.literal(collegeYears, 'Pick a year level'),
})
export type CourseInput = z.output<typeof courseSchema>

export function parseCourseForm(form: FormData) {
  return courseSchema.safeParse({
    course_code: formText(form, 'course_code'),
    course_description: formText(form, 'course_description'),
    units: formNumber(form, 'units'),
    lecture_minutes: formNumber(form, 'lecture_hours'),
    laboratory_minutes: formNumber(form, 'laboratory_hours'),
    total_minutes: formNumber(form, 'total_hours'),
    semester: formNumber(form, 'semester'),
    college_year: formNumber(form, 'college_year'),
  })
}

const ordinals = ['1st', '2nd', '3rd', '4th'] as const
export const yearLabel = (year: CollegeYear) => `${ordinals[year - 1]} year`

export const yearOptions = collegeYears.map((year) => ({ value: String(year), label: yearLabel(year) }))

export const semesterOptions = ([1, 2, 3] as const).map((semester) => ({
  value: String(semester),
  label: semesterLabels[semester],
}))

export type CourseFilters = { page: number; search: string }

export const courseKeys = {
  all: ['courses'] as const,
  list: (f: CourseFilters) => [...courseKeys.all, 'list', f] as const,
  options: () => [...courseKeys.all, 'options'] as const,
}

export const coursesQueryOptions = (filters: CourseFilters) =>
  queryOptions({
    queryKey: courseKeys.list(filters),
    queryFn: async ({ signal }) =>
      (
        await api.get<Page<Course>>('/courses', {
          signal,
          params: { page: filters.page, 'filter[search]': filters.search || undefined },
        })
      ).data,
    placeholderData: keepPreviousData,
  })

/** Whole catalog (up to 100) for pickers such as the offering form. */
export const courseOptionsQueryOptions = () =>
  queryOptions({
    queryKey: courseKeys.options(),
    queryFn: async ({ signal }) =>
      (await api.get<Page<Course>>('/courses', { signal, params: { per_page: PICKER_PAGE_SIZE } }))
        .data.data,
    staleTime: 60_000,
  })

export const courseLabel = (course: Pick<Course, 'course_code' | 'course_description'>) =>
  `${course.course_code} · ${course.course_description}`

export const courseApi = {
  create: (input: CourseInput) => api.post('/courses', input),
  update: (id: string, input: CourseInput) => api.patch(`/courses/${id}`, input),
  remove: (id: string) => api.delete(`/courses/${id}`),
}
