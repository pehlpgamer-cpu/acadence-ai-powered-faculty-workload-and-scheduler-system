import axios from 'axios'
import { api } from '#/lib/api'

/** Filename from Content-Disposition; prefers the RFC 6266 `filename*` form. */
function filenameFrom(header: unknown, fallback: string) {
  if (typeof header !== 'string') return fallback
  const match = header.match(/filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i)
  const name = match?.[1] ?? match?.[2]
  return name ? decodeURIComponent(name) : fallback
}

/**
 * GET a file and hand it to the browser as a download. Error bodies arrive as Blobs
 * with responseType "blob", so JSON errors are parsed back for fieldErrors/errorMessage.
 */
export async function downloadFile(url: string, params: Record<string, unknown>, fallbackName: string) {
  try {
    const response = await api.get<Blob>(url, { params, responseType: 'blob' })
    const href = URL.createObjectURL(response.data)
    const link = document.createElement('a')
    link.href = href
    link.download = filenameFrom(response.headers['content-disposition'], fallbackName)
    link.click()
    setTimeout(() => URL.revokeObjectURL(href), 0)
  } catch (error) {
    if (axios.isAxiosError(error) && error.response?.data instanceof Blob) {
      try {
        error.response.data = JSON.parse(await error.response.data.text())
      } catch {
        // Not JSON: leave the body as is.
      }
    }
    throw error
  }
}
