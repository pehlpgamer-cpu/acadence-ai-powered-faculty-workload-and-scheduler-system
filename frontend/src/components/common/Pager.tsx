import { CaretLeft, CaretRight } from '@phosphor-icons/react'
import { Button } from '#/components/ui/button'

type Props = {
  page: number
  lastPage: number
  total: number
  noun: string
  disabled?: boolean
  onPageChange: (page: number) => void
}

export function Pager({ page, lastPage, total, noun, disabled, onPageChange }: Props) {
  return (
    <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
      <span>
        {total} {noun} · Page {page} of {lastPage}
      </span>
      <div className="flex gap-2">
        <Button
          variant="outline"
          size="sm"
          disabled={disabled || page <= 1}
          onClick={() => onPageChange(page - 1)}
        >
          <CaretLeft /> Previous
        </Button>
        <Button
          variant="outline"
          size="sm"
          disabled={disabled || page >= lastPage}
          onClick={() => onPageChange(page + 1)}
        >
          Next <CaretRight />
        </Button>
      </div>
    </div>
  )
}
