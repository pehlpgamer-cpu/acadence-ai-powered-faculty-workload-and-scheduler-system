import { Link } from '@tanstack/react-router'
import { Buildings } from '@phosphor-icons/react'
import {
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
} from '#/components/ui/sidebar'

export function SidebarBrand() {
  return (
    <SidebarMenu>
      <SidebarMenuItem>
        <SidebarMenuButton size="lg" tooltip="Acadence" render={<Link to="/dashboard" />}>
          <div className="flex aspect-square size-8 items-center justify-center border border-[var(--line-strong)] bg-sidebar-primary shadow-[2px_2px_0_var(--ink-shadow)] text-sidebar-primary-foreground">
            <Buildings weight="duotone" className="size-4" />
          </div>
          <div className="grid flex-1 text-left text-sm leading-tight">
            <span className="truncate text-base font-black tracking-tight">Acadence</span>
            <span className="truncate text-xs text-muted-foreground">
              Faculty workload
            </span>
          </div>
        </SidebarMenuButton>
      </SidebarMenuItem>
    </SidebarMenu>
  )
}
