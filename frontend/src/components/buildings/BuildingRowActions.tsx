import { PencilSimple, Trash } from '@phosphor-icons/react'
import type { Building } from '#/lib/buildings'
import { Abilities } from '#/lib/auth'
import { Can } from '#/components/common/Can'
import { Button } from '#/components/ui/button'

type Props = {
  building: Building
  onEdit: (building: Building) => void
  onDelete: (building: Building) => void
}

export function BuildingRowActions({ building, onEdit, onDelete }: Props) {
  return (
    <div className="flex justify-end gap-1">
      <Can ability={Abilities.BUILDINGS_UPDATE}>
        <Button variant="ghost" size="sm" onClick={() => onEdit(building)}>
          <PencilSimple /> Edit<span className="sr-only"> {building.name}</span>
        </Button>
      </Can>
      <Can ability={Abilities.BUILDINGS_DELETE}>
        <Button variant="ghost" size="sm" onClick={() => onDelete(building)}>
          <Trash /> Delete<span className="sr-only"> {building.name}</span>
        </Button>
      </Can>
    </div>
  )
}
