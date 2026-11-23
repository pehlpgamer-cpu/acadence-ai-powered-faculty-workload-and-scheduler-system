import { canAny } from '#/lib/auth'
import type { NavGroup } from '#/lib/navigation'
import { useCurrentUser } from '#/hooks/use-auth'
import { NavLink } from '#/components/layout/NavLink'
import {
  SidebarGroup,
  SidebarGroupLabel,
  SidebarMenu,
} from '#/components/ui/sidebar'

/** Renders nav groups, dropping links the user cannot open. */
export function NavMain({ groups }: { groups: NavGroup[] }) {
  const { data: user } = useCurrentUser()

  return groups.map((group) => {
    const items = group.items.filter((item) => !item.ability || canAny(user, item.ability))
    if (items.length === 0) return null
    return (
      <SidebarGroup key={group.label}>
        <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
        <SidebarMenu>
          {items.map((item) => (
            <NavLink key={item.to} item={item.to === '/manual-schedule' && !canAny(user, 'workload-schedules.index') ? { ...item, title: 'My Workload' } : item} />
          ))}
        </SidebarMenu>
      </SidebarGroup>
    )
  })
}
