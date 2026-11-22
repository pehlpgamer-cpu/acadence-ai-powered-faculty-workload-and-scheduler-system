/** Read the cookie the shadcn SidebarProvider writes (sidebar_state). */
export function readSidebarOpen(fallback = true) {
  if (typeof document === 'undefined') return fallback
  const match = document.cookie.match(/(?:^|;\s*)sidebar_state=(true|false)/)
  return match ? match[1] === 'true' : fallback
}
