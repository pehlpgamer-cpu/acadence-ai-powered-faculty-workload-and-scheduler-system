import axios from 'axios'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { Accept: 'application/json' },
})
api.interceptors.request.use((config) => {
  const token = sessionStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (
      error.response?.status === 401 &&
      !error.config?.url?.startsWith('/auth/login') &&
      !error.config?.url?.startsWith('/auth/register')
    ) {
      sessionStorage.removeItem('token')
      window.location.assign('/login')
    }
    return Promise.reject(error)
  },
)
export function errorMessage(error: unknown) {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data
    if (data?.errors) return Object.values(data.errors).flat().join(' ')
    return data?.message || 'Unable to reach the server. Please try again.'
  }
  return 'Something went wrong. Please try again.'
}
