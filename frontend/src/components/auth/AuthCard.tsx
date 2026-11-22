import type { ReactNode } from 'react'
import { Brand } from '#/components/common/Brand'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '#/components/ui/card'

type Props = {
  title: string
  description: string
  children: ReactNode
}

/** Centered brand + card frame shared by every signed-out screen. */
export function AuthCard({ title, description, children }: Props) {
  return (
    <main className="flex min-h-screen items-center justify-center bg-muted/40 p-4">
      <div className="w-full max-w-md">
        <Brand className="mb-8 justify-center text-xl" />
        <Card>
          <CardHeader>
            <CardTitle className="text-2xl">{title}</CardTitle>
            <CardDescription>{description}</CardDescription>
          </CardHeader>
          <CardContent>{children}</CardContent>
        </Card>
      </div>
    </main>
  )
}
