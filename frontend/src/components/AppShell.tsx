import type { ReactNode } from 'react'
import { SignOut } from '@phosphor-icons/react'
import { Brand } from '#/components/common/Brand'
import { Badge } from '#/components/ui/badge'
import { Button } from '#/components/ui/button'
import { useCurrentUser, useLogout } from '#/hooks/use-auth'

export function AppShell({ children }: { children: ReactNode }) {
  const { data: user } = useCurrentUser()
  const logout = useLogout()
  return (
    <div className="min-h-screen bg-muted/40">
      <header className="border-b bg-background">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
          <Brand className="text-lg" />
          <div className="flex items-center gap-3">
            {user && (
              <div className="hidden items-center gap-2 text-sm sm:flex">
                <span className="font-medium">{user.name}</span>
                {user.roles.map((role) => (
                  <Badge key={role} variant="secondary" className="capitalize">
                    {role}
                  </Badge>
                ))}
              </div>
            )}
            <Button
              variant="ghost"
              disabled={logout.isPending}
              onClick={() => logout.mutate()}
            >
              <SignOut /> Sign out
            </Button>
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-6xl space-y-6 px-4 py-10 sm:px-6">{children}</main>
    </div>
  )
}
