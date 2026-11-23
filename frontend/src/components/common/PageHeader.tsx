import type { ReactNode } from 'react'

type Props = {
  eyebrow?: string
  title: string
  description?: string
  actions?: ReactNode
  featured?: boolean
}

export function PageHeader({
  eyebrow,
  title,
  description,
  actions,
  featured = false,
}: Props) {
  return (
    <div
      className={`flex flex-wrap items-end justify-between gap-4 ${featured ? 'workload-hero p-5 sm:p-7' : 'border-b border-[var(--line-strong)] pb-4'}`}
    >
      <div>
        {eyebrow && (
          <p className="mb-2 font-mono text-xs font-semibold tracking-wider text-muted-foreground uppercase">
            {eyebrow}
          </p>
        )}
        <h1 className="text-3xl font-black leading-[1.06] tracking-[-0.04em] sm:text-4xl">
          {title}
        </h1>
        {description && (
          <p className="mt-2 max-w-2xl text-sm leading-relaxed text-muted-foreground sm:text-base">
            {description}
          </p>
        )}
      </div>
      {actions}
    </div>
  )
}
