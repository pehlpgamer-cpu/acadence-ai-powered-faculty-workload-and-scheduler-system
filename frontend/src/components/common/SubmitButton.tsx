import type { ComponentProps, ReactNode } from 'react'
import { Button } from '#/components/ui/button'
import { Spinner } from '#/components/ui/spinner'

type Props = ComponentProps<typeof Button> & {
  pending: boolean
  pendingLabel?: ReactNode
}

export function SubmitButton({ pending, pendingLabel, children, disabled, ...props }: Props) {
  return (
    <Button type="submit" disabled={pending || disabled} {...props}>
      {pending && <Spinner />}
      {pending ? (pendingLabel ?? children) : children}
    </Button>
  )
}
