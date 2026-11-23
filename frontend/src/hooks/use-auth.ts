import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from '@tanstack/react-router'
import { api, type ApiEnvelope } from '#/lib/api'
import { can, meQueryOptions, type Ability, type AuthToken } from '#/lib/auth'
import { clearToken, setToken } from '#/lib/token'

export function useCurrentUser() {
  return useQuery(meQueryOptions())
}

export function useCan(ability: Ability) {
  const { data } = useCurrentUser()
  return can(data, ability)
}

/** Login or register, store token, load the user, then go to the app. */
export function useAuthenticate(mode: 'login' | 'register') {
  const navigate = useNavigate()
  const client = useQueryClient()
  return useMutation({
    meta: { successMessage: mode === 'login' ? 'Signed in' : 'Account created' },
    mutationFn: async (values: Record<string, string>) =>
      (await api.post<ApiEnvelope<AuthToken>>(`/auth/${mode}`, values)).data
        .data,
    onSuccess: async ({ access_token }) => {
      setToken(access_token)
      client.removeQueries({ queryKey: meQueryOptions().queryKey })
      await navigate({ to: '/dashboard' })
    },
  })
}

export function useLogout() {
  const navigate = useNavigate()
  const client = useQueryClient()
  return useMutation({
    // Token is dropped locally even if the server call fails (expired token, offline).
    meta: { successMessage: 'Signed out' },
    mutationFn: () => api.post('/auth/logout').catch(() => undefined),
    onSettled: async () => {
      clearToken()
      client.clear()
      await navigate({ to: '/login' })
    },
  })
}
