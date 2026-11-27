import axios from 'axios'
import { clearToken, getToken } from '#/lib/token'

/** Laravel JSON envelope from App\Traits\ApiResponses. */
export type ApiEnvelope<T> = { data: T; message: string; status: number }

/** Laravel LengthAwarePaginator JSON, returned by every list endpoint. */
export type Page<T> = {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
}

/** Pickers load a whole catalog in one request; the API caps per_page at 100. */
export const PICKER_PAGE_SIZE = 100

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

const PUBLIC_PATHS = ['/auth/login', '/auth/register']

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const url: string = error.config?.url ?? ''
    if (
      error.response?.status === 401 &&
      !PUBLIC_PATHS.some((path) => url.startsWith(path))
    ) {
      clearToken()
      window.location.assign('/login')
    }
    return Promise.reject(error)
  },
)

export function httpStatus(error: unknown) {
  return axios.isAxiosError(error) ? error.response?.status : undefined
}

/** Laravel 422 body: { message, errors: { field: [msg] } } → { field: msg }. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!axios.isAxiosError(error)) return {}
  const errors = error.response?.data?.errors as
    | Record<string, string[]>
    | undefined
  if (!errors) return {}
  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [field, messages[0]]),
  )
}

/** All Laravel validation messages, including multiple issues under the same field. */
export function validationMessages(error: unknown): string[] {
  if (!axios.isAxiosError(error) || error.response?.status !== 422) return []
  const errors = error.response.data?.errors as Record<string, string[]> | undefined
  return Object.values(errors ?? {}).flat()
}

export function errorMessage(error: unknown) {
  if (axios.isAxiosError(error)) {
    const status = error.response?.status
    if (status === 403) return 'You do not have permission to do that.'
    if (status === 422) return 'Please fix the highlighted fields.'
    const data = error.response?.data
    return data?.message || 'Unable to reach the server. Please try again.'
  }
  return 'Something went wrong. Please try again.'
}
