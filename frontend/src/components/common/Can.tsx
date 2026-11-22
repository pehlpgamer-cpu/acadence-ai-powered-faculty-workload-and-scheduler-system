import type { ReactNode } from 'react'
import type { Ability } from '#/lib/auth'
import { useCan } from '#/hooks/use-auth'

/** Render children only when the current user holds the ability. */
export function Can({ ability, children }: { ability: Ability; children: ReactNode }) {
  return useCan(ability) ? children : null
}
