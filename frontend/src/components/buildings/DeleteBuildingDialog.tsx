import { errorMessage } from '#/lib/api'
import type { Building } from '#/lib/buildings'
import { useDeleteBuilding } from '#/hooks/use-buildings'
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

type Props = {
  building: Building | null
  onClose: () => void
  onDeleted: () => void
}

export function DeleteBuildingDialog({ building, onClose, onDeleted }: Props) {
  const remove = useDeleteBuilding()

  return (
    <Dialog
      open={!!building}
      onOpenChange={(open) => {
        if (!open) {
          remove.reset()
          onClose()
        }
      }}
    >
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete building?</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete {building?.name}?
          </DialogDescription>
        </DialogHeader>
        <FormAlert message={remove.error ? errorMessage(remove.error) : null} />
        <div className="flex justify-end gap-2">
          <Button variant="outline" onClick={onClose}>
            Cancel
          </Button>
          <Button
            variant="destructive"
            disabled={remove.isPending}
            onClick={() =>
              building &&
              remove.mutate(building.id, {
                onSuccess: () => {
                  remove.reset()
                  onDeleted()
                },
              })
            }
          >
            {remove.isPending && <Spinner />} Delete building
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  )
}
