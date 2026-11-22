import type { ReactNode } from 'react'
import type { Icon } from '@phosphor-icons/react'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '#/components/ui/card'
import { Progress } from '#/components/ui/progress'
import { cn } from '#/lib/utils'

type Props = {
  title: string
  icon: Icon
  value: ReactNode
  /** One line under the value: what it means or what to do. */
  detail?: ReactNode
  /** 0-100; draws a bar when set. */
  progress?: number
  tone?: 'default' | 'warning'
}

/** One dashboard metric: label, big value, optional progress bar and hint. */
export function StatCard({ title, icon: IconComponent, value, detail, progress, tone = 'default' }: Props) {
  return (
    <Card className={cn(tone === 'warning' && 'border-destructive/50')}>
      <CardHeader className="flex flex-row items-center justify-between gap-2 pb-2">
        <CardDescription className="font-medium">{title}</CardDescription>
        <IconComponent aria-hidden className={cn('size-5 text-muted-foreground', tone === 'warning' && 'text-destructive')} />
      </CardHeader>
      <CardContent className="space-y-2">
        <CardTitle className="text-3xl tabular-nums">{value}</CardTitle>
        {progress !== undefined && <Progress value={progress} aria-label={`${title}: ${progress}%`} />}
        {detail && <p className="text-sm text-muted-foreground">{detail}</p>}
      </CardContent>
    </Card>
  )
}
