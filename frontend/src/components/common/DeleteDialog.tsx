import type { ReactNode } from 'react'
import type { UseMutationResult } from '@tanstack/react-query'
import { errorMessage } from '#/lib/api'
import { FormAlert } from '#/components/common/FormAlert'
import { Button } from '#/components/ui/button'
import { Spinner } from '#/components/ui/spinner'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '#/components/ui/dialog'

type DeleteMutation = Pick<
  UseMutationResult<unknown, Error, string>,
  'mutate' | 'reset' | 'isPending' | 'error'
>

type Props<T extends { id: string }> = {
  /** Row to delete; null keeps the dialog closed. */
  item: T | null
  /** Singular noun, e.g. "course". */
  noun: string
  describe: (item: T) => ReactNode
  mutation: DeleteMutation
  onClose: () => void
  /** Defaults to onClose. */
  onDeleted?: () => void
}

/** Confirm-and-delete dialog; shows the API's reason when deletion is refused. */
export function DeleteDialog<T extends { id: string }>({
  item,
  noun,
  describe,
  mutation,
  onClose,
  onDeleted,
}: Props<T>) {
  function close() {
    mutation.reset()
    onClose()
  }

  return (
    <Dialog open={!!item} onOpenChange={(open) => !open && close()}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete {noun}?</DialogTitle>
          <DialogDescription>
            {item && <>Are you sure you want to delete {describe(item)}?</>}
          </DialogDescription>
        </DialogHeader>
        <FormAlert message={mutation.error ? errorMessage(mutation.error) : null} />
        <div className="flex justify-end gap-2">
          <Button variant="outline" onClick={close}>
            Cancel
          </Button>
          <Button
            variant="destructive"
            disabled={mutation.isPending}
            onClick={() =>
              item &&
              mutation.mutate(item.id, {
                onSuccess: () => {
                  mutation.reset()
                  ;(onDeleted ?? onClose)()
                },
              })
            }
          >
            {mutation.isPending && <Spinner />} Delete {noun}
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  )
}
