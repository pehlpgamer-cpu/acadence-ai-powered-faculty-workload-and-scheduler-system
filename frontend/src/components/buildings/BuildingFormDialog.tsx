import type { FormEventHandler } from 'react'
import type { Building } from '#/lib/buildings'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { Label } from '#/components/ui/label'
import { Alert, AlertDescription } from '#/components/ui/alert'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '#/components/ui/dialog'

type Props = {
  open: boolean
  editing: Building | null
  error: string
  isPending: boolean
  onOpenChange: (open: boolean) => void
  onSubmit: FormEventHandler<HTMLFormElement>
}

export function BuildingFormDialog({
  open,
  editing,
  error,
  isPending,
  onOpenChange,
  onSubmit,
}: Props) {
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>
            {editing ? 'Edit building' : 'Add building'}
          </DialogTitle>
          <DialogDescription>
            Enter the building details below.
          </DialogDescription>
        </DialogHeader>
        <form onSubmit={onSubmit} className="space-y-4" noValidate>
          {error && (
            <Alert variant="destructive" role="alert">
              <AlertDescription>{error}</AlertDescription>
            </Alert>
          )}
          <div className="space-y-2">
            <Label htmlFor="building-name">Name</Label>
            <Input
              id="building-name"
              name="name"
              defaultValue={editing?.name}
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div className="space-y-2">
              <Label htmlFor="floors">Floors</Label>
              <Input
                id="floors"
                name="floors"
                type="number"
                min="1"
                max="10"
                defaultValue={editing?.floors ?? 1}
              />
            </div>
            <div className="space-y-2">
              <Label htmlFor="rooms">Rooms</Label>
              <Input
                id="rooms"
                name="rooms"
                type="number"
                min="1"
                max="100"
                defaultValue={editing?.rooms ?? 1}
              />
            </div>
          </div>
          <div className="space-y-2">
            <Label htmlFor="map">Google Maps URL (optional)</Label>
            <Input
              id="map"
              name="google_map_link"
              type="url"
              defaultValue={editing?.google_map_link ?? ''}
            />
          </div>
          <Button type="submit" className="w-full" disabled={isPending}>
            {isPending ? 'Saving…' : 'Save building'}
          </Button>
        </form>
      </DialogContent>
    </Dialog>
  )
}
