import { queryOptions } from '@tanstack/react-query'
import { api } from '#/lib/api'
import type { Course } from '#/lib/courses'

export type Placement = { course_id: string; college_year: number; semester: number }
export type Curriculum = {
  id: string
  version: number
  name: string
  status: 'draft' | 'published' | 'retired'
  courses: (Course & { pivot: Placement })[]
}

export const curriculumUrl = (programId: string) => '/programs/' + programId + '/curriculums'

export const curriculumsQueryOptions = (programId: string) => queryOptions({
  queryKey: ['curriculums', programId],
  enabled: Boolean(programId),
  queryFn: async ({ signal }) => (await api.get<{ data: Curriculum[] }>(curriculumUrl(programId), { signal })).data.data,
})
