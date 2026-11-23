import { Link, useLocation } from '@tanstack/react-router'
import { isActivePath, type NavItem } from '#/lib/navigation'
import {
  SidebarMenuButton,
  SidebarMenuItem,
  useSidebar,
} from '#/components/ui/sidebar'

export function NavLink({ item }: { item: NavItem }) {
  const pathname = useLocation({ select: (l) => l.pathname })
  const { isMobile, setOpenMobile } = useSidebar()
  const active = isActivePath(pathname, item.to)
  const Icon = item.icon

  return (
    <SidebarMenuItem>
      <SidebarMenuButton
        isActive={active}
        tooltip={item.title}
        aria-label={item.title}
        aria-current={active ? 'page' : undefined}
        // Close the mobile sheet after navigating.
        onClick={() => isMobile && setOpenMobile(false)}
        render={<Link to={item.to} />}
      >
        <Icon weight={active ? 'fill' : 'regular'} />
        <span>{item.title}</span>
      </SidebarMenuButton>
    </SidebarMenuItem>
  )
}
