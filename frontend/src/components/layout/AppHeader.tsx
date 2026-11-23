import { TermSelect } from '#/components/academic-terms/TermSelect'
import { Breadcrumbs } from '#/components/layout/Breadcrumbs'
import { Separator } from '#/components/ui/separator'
import { SidebarTrigger } from '#/components/ui/sidebar'

export function AppHeader() {
  return (
    <header className="sticky top-0 z-10 flex h-14 shrink-0 items-center gap-2 border-b border-[var(--line-strong)] bg-card px-4 md:px-6">
      <SidebarTrigger className="-ml-1" />
      <Separator
        orientation="vertical"
        className="mr-2 data-vertical:h-4 data-vertical:self-center"
      />
      <div className="hidden min-w-0 sm:block">
        <Breadcrumbs />
      </div>
      <div className="ml-auto">
        <TermSelect />
      </div>
    </header>
  )
}
