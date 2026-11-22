import { Buildings, Info, type Icon } from '@phosphor-icons/react'
import type { LinkProps } from '@tanstack/react-router'
import { Abilities, type Ability } from '#/lib/auth'

export type NavItem = {
  title: string
  to: NonNullable<LinkProps['to']>
  icon: Icon
  /** Hide the link unless the user holds this ability. */
  ability?: Ability
}

export type NavGroup = { label: string; items: NavItem[] }

/** Single source for the side nav. Add new pages here. */
export const navigation: NavGroup[] = [
  {
    label: 'Campus',
    items: [
      {
        title: 'Buildings',
        to: '/buildings',
        icon: Buildings,
        ability: Abilities.BUILDINGS_INDEX,
      },
    ],
  },
  {
    label: 'Help',
    items: [{ title: 'About', to: '/about', icon: Info }],
  },
]

export const isActivePath = (pathname: string, to: string) =>
  pathname === to || pathname.startsWith(`${to}/`)
