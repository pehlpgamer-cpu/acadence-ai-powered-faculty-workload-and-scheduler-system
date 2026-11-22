import { Outlet } from '@tanstack/react-router'
import { readSidebarOpen } from '#/lib/sidebar-state'
import { AppSidebar } from '#/components/AppSidebar'
import { AppHeader } from '#/components/layout/AppHeader'
import { SidebarInset, SidebarProvider } from '#/components/ui/sidebar'
import { TooltipProvider } from '#/components/ui/tooltip'

/** Layout for signed-in pages: side nav + header + page outlet. */
export function AppShell() {
  return (
    <TooltipProvider>
      <SidebarProvider defaultOpen={readSidebarOpen()}>
        <AppSidebar />
        <SidebarInset>
          <AppHeader />
          <div className="flex-1 p-4 md:p-8">
            <div className="mx-auto w-full max-w-6xl space-y-6">
              <Outlet />
            </div>
          </div>
        </SidebarInset>
      </SidebarProvider>
    </TooltipProvider>
  )
}
