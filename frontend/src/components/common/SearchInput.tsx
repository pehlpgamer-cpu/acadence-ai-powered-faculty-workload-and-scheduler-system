import type { ComponentProps } from 'react'
import { MagnifyingGlass } from '@phosphor-icons/react'
import { Input } from '#/components/ui/input'

type Props = Omit<ComponentProps<typeof Input>, 'onChange' | 'value'> & {
  value: string
  onValueChange: (value: string) => void
}

export function SearchInput({ value, onValueChange, ...props }: Props) {
  return (
    <div className="relative max-w-sm">
      <MagnifyingGlass
        aria-hidden
        className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground"
        size={16}
      />
      <Input
        type="search"
        className="pl-9"
        value={value}
        onChange={(e) => onValueChange(e.target.value)}
        {...props}
      />
    </div>
  )
}
