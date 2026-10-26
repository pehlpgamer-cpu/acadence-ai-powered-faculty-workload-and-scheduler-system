import { createFileRoute } from '@tanstack/react-router'

import { AppSidebar } from '#components/AppSidebar'
import { SidebarProvider, SidebarTrigger } from '#components/ui/sidebar'
export const Route = createFileRoute('/about')({
  component: RouteComponent,
})

function RouteComponent() {
  return (
  <>
    <div>Hello "/about"!</div>
    <SidebarProvider>
      <AppSidebar />
      <main>
        <SidebarTrigger />
      </main>
    </SidebarProvider>
  </>)
}
