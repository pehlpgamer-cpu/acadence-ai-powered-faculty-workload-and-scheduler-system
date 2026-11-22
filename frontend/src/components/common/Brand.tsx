import { Buildings } from '@phosphor-icons/react'
import { cn } from '#/lib/utils'

export function Brand({ className }: { className?: string }) {
  return (
    <div className={cn('flex items-center gap-2 font-semibold', className)}>
      <Buildings size="1.4em" weight="duotone" className="text-primary" />
      Acadence
    </div>
  )
}
