import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { z } from 'zod'
import { api } from '#/lib/api'

export const scheduleDays = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as const
export type ScheduleDay = (typeof scheduleDays)[number]

/** Mirrors WorkloadScheduleResource attributes. */
export type WorkloadSchedule = {
  id: string
  academic_term_id: string
  is_on_site: boolean
  is_locked: boolean
  faculty?: { id: number; name: string } | null
  room?: { id: string; name: string } | null
  course?: { course_code: string } | null
  course_offering?: { college_section?: { label: string } | null } | null
  /** "HH:MM:SS" */
  time_start: string
  /** "HH:MM:SS" */
  time_end: string
  day: ScheduleDay
  workload_type?: { type: string } | null
  workload_type_id: string
  /** Integer users.id, same type as CurrentUser.id. */
  faculty_id: number
  /** Derived from the offering by the API. */
  course_id: string | null
  /** Teaching entries point at the offering they teach. */
  course_offering_id: string | null
  room_id: string | null
}

/** Laravel LengthAwarePaginator JSON (WorkloadScheduleController@index). */
export type WorkloadSchedulePage = {
  data: WorkloadSchedule[]
  current_page: number
  last_page: number
  total: number
}

/** "HH:MM" -> "HH:MM:SS" so string comparison orders times correctly. */
const withSeconds = (t: string) => (t.length === 5 ? `${t}:00` : t)

const time = z
  .string()
  .regex(/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/, 'Use HH:MM')

// Mirrors Store/ReplaceWorkloadScheduleRequest rules.
export const workloadScheduleSchema = z
  .object({
    is_on_site: z.boolean(),
    is_locked: z.boolean().optional(),
    time_start: time,
    time_end: time,
    day: z.enum(scheduleDays, 'Pick a day'),
    workload_type_id: z.uuid('Pick a workload type'),
    faculty_id: z.number('Pick a faculty member').int().positive(),
    course_offering_id: z.uuid().nullable(),
    room_id: z.uuid().nullable(),
  })
  .refine((v) => withSeconds(v.time_end) > withSeconds(v.time_start), {
    message: 'End time must be after start time',
    path: ['time_end'],
  })
export type WorkloadScheduleInput = z.output<typeof workloadScheduleSchema>

/** Schedules are always listed for one term. */
export type WorkloadScheduleFilters = {
  termId: string
  page: number
  facultyId?: number
  workloadTypeId?: string
  courseOfferingId?: string
  roomId?: string
}

export const workloadScheduleKeys = {
  all: ['workload-schedules'] as const,
  list: (f: WorkloadScheduleFilters) =>
    [...workloadScheduleKeys.all, 'list', f] as const,
  detail: (id: string) => [...workloadScheduleKeys.all, 'detail', id] as const,
}

export const workloadSchedulesQueryOptions = (filters: WorkloadScheduleFilters) =>
  queryOptions({
    queryKey: workloadScheduleKeys.list(filters),
    queryFn: async ({ signal }) =>
      (
        await api.get<WorkloadSchedulePage>('/workload-schedules', {
          signal,
          params: {
            page: filters.page,
            'filter[academic_term_id]': filters.termId,
            'filter[faculty_id]': filters.facultyId,
            'filter[workload_type_id]': filters.workloadTypeId,
            'filter[course_offering_id]': filters.courseOfferingId,
            'filter[room_id]': filters.roomId,
          },
        })
      ).data,
    placeholderData: keepPreviousData,
  })

export const workloadScheduleApi = {
  create: (termId: string, input: WorkloadScheduleInput) =>
    api.post('/workload-schedules', { academic_term_id: termId, ...input }),
  update: (id: string, input: Partial<WorkloadScheduleInput>) =>
    api.patch(`/workload-schedules/${id}`, input),
  replace: (id: string, termId: string, input: WorkloadScheduleInput) =>
    api.put(`/workload-schedules/${id}`, { academic_term_id: termId, ...input }),
  remove: (id: string) => api.delete(`/workload-schedules/${id}`),
}
