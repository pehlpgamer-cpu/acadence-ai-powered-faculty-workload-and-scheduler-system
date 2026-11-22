import { useState, type FormEvent } from 'react'
import { errorMessage, fieldErrors } from '#/lib/api'
import { parseBuildingForm, type Building } from '#/lib/buildings'
import { zodFieldErrors } from '#/lib/validation'
import { useSaveBuilding } from '#/hooks/use-buildings'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '#/components/ui/dialog'

type Props = {
  open: boolean
  /** null = create, Building = edit */
  building: Building | null
  onOpenChange: (open: boolean) => void
}

export function BuildingFormDialog({ open, building, onOpenChange }: Props) {
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{building ? 'Edit building' : 'Add building'}</DialogTitle>
          <DialogDescription>Enter the building details below.</DialogDescription>
        </DialogHeader>
        {/* key resets form + mutation state per building */}
        {open && (
          <BuildingForm
            key={building?.id ?? 'new'}
            building={building}
            onSaved={() => onOpenChange(false)}
          />
        )}
      </DialogContent>
    </Dialog>
  )
}

function BuildingForm({ building, onSaved }: { building: Building | null; onSaved: () => void }) {
  const save = useSaveBuilding(building?.id ?? null)
  const [clientErrors, setClientErrors] = useState<Record<string, string>>({})
  const serverErrors = fieldErrors(save.error)
  const errors = { ...serverErrors, ...clientErrors }
  const formError = save.error && !Object.keys(serverErrors).length ? errorMessage(save.error) : null

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const parsed = parseBuildingForm(new FormData(event.currentTarget))
    if (!parsed.success) {
      setClientErrors(zodFieldErrors(parsed.error))
      return
    }
    setClientErrors({})
    save.mutate(parsed.data, { onSuccess: onSaved })
  }

  return (
    <form onSubmit={submit} noValidate>
      <FieldGroup>
        <FormAlert message={formError} />
        <FormField
          id="building-name"
          name="name"
          label="Name"
          maxLength={32}
          defaultValue={building?.name}
          error={errors.name}
        />
        <div className="grid grid-cols-2 gap-4">
          <FormField
            name="floors"
            label="Floors"
            type="number"
            min={1}
            max={10}
            defaultValue={building?.floors ?? 1}
            error={errors.floors}
          />
          <FormField
            name="rooms"
            label="Rooms"
            type="number"
            min={1}
            max={100}
            defaultValue={building?.rooms ?? 1}
            error={errors.rooms}
          />
        </div>
        <FormField
          id="map"
          name="google_map_link"
          label="Google Maps URL (optional)"
          type="url"
          defaultValue={building?.google_map_link ?? ''}
          error={errors.google_map_link}
        />
        <SubmitButton className="w-full" pending={save.isPending} pendingLabel="Saving…">
          Save building
        </SubmitButton>
      </FieldGroup>
    </form>
  )
}
