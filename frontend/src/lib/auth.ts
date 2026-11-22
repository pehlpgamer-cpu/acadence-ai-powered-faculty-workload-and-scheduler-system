import { queryOptions } from '@tanstack/react-query'
import { redirect } from '@tanstack/react-router'
import { z } from 'zod'
import { api, type ApiEnvelope } from '#/lib/api'
import { getToken } from '#/lib/token'
import type { QueryClient } from '@tanstack/react-query'

/** Mirrors App\Permissions\V1\Abilities (backend). */
export const Abilities = {
  ACADEMIC_TERMS_INDEX: 'academic-terms.index',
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
