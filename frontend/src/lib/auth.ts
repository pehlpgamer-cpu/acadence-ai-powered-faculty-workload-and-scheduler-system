import { queryOptions } from '@tanstack/react-query'
import { redirect } from '@tanstack/react-router'
import { z } from 'zod'
import { api, type ApiEnvelope } from '#/lib/api'
import { getToken } from '#/lib/token'
import type { QueryClient } from '@tanstack/react-query'

/** Mirrors App\Permissions\V1\Abilities (backend). */
export const Abilities = {
  FACULTY_DESIGNATIONS_INDEX: 'faculty-designations.index',
  FACULTY_DESIGNATIONS_MANAGE: 'faculty-designations.manage',
  FACULTY_DESIGNATIONS_ASSIGN: 'faculty-designations.assign',
  WORKLOAD_POLICIES_MANAGE: 'workload-policies.manage',
  RESEARCH_ACTIVITIES_MANAGE: 'research-activities.manage',
  SCHEDULING_INPUTS_VIEW: 'rooms.index',
  SCHEDULE_VERSIONS_INDEX: 'schedule-versions.index',
  SCHEDULE_VERSIONS_MANAGE: 'schedule-versions.manage',
  SCHEDULE_VERSIONS_PUBLISH: 'schedule-versions.publish',
  SCHEDULE_GENERATION_RUN: 'schedule-generation.run',
  SCHEDULE_EXPORTS_FACULTY: 'schedule-exports.faculty',
  SCHEDULE_EXPORTS_OWNER_FACULTY: 'schedule-exports.owner.faculty',
  SCHEDULE_EXPORTS_SECTIONS: 'schedule-exports.sections',
  SCHEDULE_EXPORTS_COMPLETE: 'schedule-exports.complete',
  WORKLOAD_SCHEDULES_INDEX: 'workload-schedules.index',
  WORKLOAD_SCHEDULES_CREATE: 'workload-schedules.create',
  WORKLOAD_SCHEDULES_UPDATE: 'workload-schedules.update',
  WORKLOAD_SCHEDULES_DELETE: 'workload-schedules.delete',
  ACADEMIC_TERMS_INDEX: 'academic-terms.index',
  COURSES_INDEX: 'courses.index',
  COURSES_CREATE: 'courses.create',
  COURSES_UPDATE: 'courses.update',
  COURSES_DELETE: 'courses.delete',
  COLLEGE_SECTIONS_INDEX: 'college-sections.index',
  COLLEGE_SECTIONS_CREATE: 'college-sections.create',
  COLLEGE_SECTIONS_UPDATE: 'college-sections.update',
  COLLEGE_SECTIONS_DELETE: 'college-sections.delete',
  COURSE_OFFERINGS_INDEX: 'course-offerings.index',
  COURSE_OFFERINGS_CREATE: 'course-offerings.create',
  COURSE_OFFERINGS_UPDATE: 'course-offerings.update',
  COURSE_OFFERINGS_DELETE: 'course-offerings.delete',
  PROGRAMS_INDEX: 'programs.index',
  BUILDINGS_INDEX: 'buildings.index',
  BUILDINGS_CREATE: 'buildings.create',
  BUILDINGS_UPDATE: 'buildings.update',
  BUILDINGS_DELETE: 'buildings.delete',
} as const
export type Ability = (typeof Abilities)[keyof typeof Abilities]

export type CurrentUser = {
  id: number
  name: string
  email: string
  roles: string[]
  permissions: string[]
}

export type AuthToken = { access_token: string; token_type: 'Bearer' }

export const loginSchema = z.object({
  email: z.email('Enter a valid email'),
  password: z.string().min(1, 'Password is required'),
})

// Mirrors RegisterUserRequest rules.
export const registerSchema = z
  .object({
    name: z.string().trim().min(1, 'Name is required').max(255),
    email: z.email('Enter a valid email').max(255),
    password: z
      .string()
      .min(15, 'Password must be 15–64 characters')
      .max(64, 'Password must be 15–64 characters')
      .regex(/[a-z]/, 'Password needs a lowercase letter')
      .regex(/[A-Z]/, 'Password needs an uppercase letter')
      .regex(/[0-9]/, 'Password needs a number')
      .regex(/[^a-zA-Z0-9]/, 'Password needs a symbol'),
    password_confirmation: z.string(),
  })
  .refine((v) => v.password === v.password_confirmation, {
    message: 'Passwords do not match',
    path: ['password_confirmation'],
  })

export const meQueryOptions = () =>
  queryOptions({
    queryKey: ['auth', 'me'],
    queryFn: async () =>
      (await api.get<ApiEnvelope<CurrentUser>>('/auth/me')).data.data,
    staleTime: 5 * 60_000,
  })

export const can = (user: CurrentUser | undefined, ability: Ability) =>
  !!user?.permissions.includes(ability)

/** True when the user holds the ability, or any one of a list. */
export const canAny = (user: CurrentUser | undefined, abilities: Ability | readonly Ability[]) =>
  (typeof abilities === 'string' ? [abilities] : abilities).some((ability) => can(user, ability))

/** Route guard: token must exist and /auth/me must succeed. */
export async function requireAuth(queryClient: QueryClient) {
  if (!getToken()) throw redirect({ to: '/login' })
  try {
    return await queryClient.ensureQueryData(meQueryOptions())
  } catch {
    throw redirect({ to: '/login' })
  }
}

/** Route guard for login/register pages. */
export function requireGuest() {
  if (getToken()) throw redirect({ to: '/buildings' })
}
