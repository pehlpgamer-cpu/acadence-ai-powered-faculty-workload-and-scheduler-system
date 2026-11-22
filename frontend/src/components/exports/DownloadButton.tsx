import type { ComponentProps } from 'react'
import { DownloadSimple } from '@phosphor-icons/react'
import { Button } from '#/components/ui/button'
import { Spinner } from '#/components/ui/spinner'

type Props = Omit<ComponentProps<typeof Button>, 'children'> & {
  pending: boolean
  label: string
}

/** Download action with a busy state while the file is being built. */
export function DownloadButton({ pending, label, disabled, ...button }: Props) {
  return (
    <Button disabled={pending || disabled} {...button}>
      {pending ? <Spinner /> : <DownloadSimple />}
      {pending ? 'Preparing…' : label}
    </Button>
  )
}
