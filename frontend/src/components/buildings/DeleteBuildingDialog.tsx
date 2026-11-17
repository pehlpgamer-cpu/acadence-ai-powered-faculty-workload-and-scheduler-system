import type { Building } from '#/lib/buildings'
import { Button } from '#/components/ui/button'
import { Alert, AlertDescription } from '#/components/ui/alert'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '#/components/ui/dialog'

type Props = {
  deleting: Building | null
  error: string
  isPending: boolean
  onCancel: () => void
  onConfirm: () => void
}

export function DeleteBuildingDialog({
  deleting,
  error,
  isPending,
  onCancel,
  onConfirm,
}: Props) {
  return (
    <Dialog
      open={!!deleting}
      onOpenChange={(value) => {
        if (!value) onCancel()
      }}
    >
      <DialogContent>
        <DialogHeader>
          <DialogTitle>Delete building?</DialogTitle>
          <DialogDescription>
            Are you sure you want to delete {deleting?.name}?
          </DialogDescription>
        </DialogHeader>
        {error && (
          <Alert variant="destructive" role="alert">
            <AlertDescription>{error}</AlertDescription>
          </Alert>
        )}
        <div className="flex justify-end gap-2">
          <Button variant="outline" onClick={onCancel}>
            Cancel
          </Button>
          <Button
            variant="destructive"
            disabled={isPending}
            onClick={onConfirm}
          >
            Delete building
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  )
}
