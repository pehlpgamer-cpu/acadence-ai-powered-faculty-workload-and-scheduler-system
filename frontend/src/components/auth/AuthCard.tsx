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
    <main className="app-grid flex min-h-dvh items-center justify-center bg-secondary p-5">
      <div className="w-full max-w-md">
        <Brand className="mb-6 justify-center text-xl font-black tracking-tight" />
        <Card>
          <CardHeader>
            <CardTitle className="text-3xl font-black tracking-tight">{title}</CardTitle>
            <CardDescription>{description}</CardDescription>
          </CardHeader>
          <CardContent>{children}</CardContent>
        </Card>
      </div>
    </main>
  )
}
