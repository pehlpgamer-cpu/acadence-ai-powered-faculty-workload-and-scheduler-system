import type { ReactNode } from 'react'
import type { Icon } from '@phosphor-icons/react'
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '#/components/ui/card'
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
  color?: 'blue' | 'green' | 'lilac' | 'amber'
}

const cardColor = {
  blue: 'bg-[var(--paper-blue)]',
  green: 'bg-[var(--paper-green)]',
  lilac: 'bg-[var(--paper-lilac)]',
  amber: 'bg-[var(--paper-amber)]',
}

/** One dashboard metric: label, big value, optional progress bar and hint. */
export function StatCard({
  title,
  icon: IconComponent,
  value,
  detail,
  progress,
  tone = 'default',
  color,
}: Props) {
  return (
    <Card className={cn('min-w-0', color && cardColor[color])}>
      <CardHeader className="flex flex-row items-center justify-between gap-2 pb-2">
        <CardDescription className="font-mono text-xs font-semibold tracking-tight">
          {title}
        </CardDescription>
        <IconComponent
          aria-hidden
          className={cn(
            'size-5 text-muted-foreground',
            tone === 'warning' && 'text-destructive',
          )}
        />
      </CardHeader>
      <CardContent className="space-y-2">
        <CardTitle className="break-words text-2xl font-black leading-none tracking-tight tabular-nums sm:text-3xl">
          {value}
        </CardTitle>
        {progress !== undefined && (
          <Progress value={progress} aria-label={`${title}: ${progress}%`} />
        )}
        {detail && <p className="text-sm text-muted-foreground">{detail}</p>}
      </CardContent>
    </Card>
  )
}
