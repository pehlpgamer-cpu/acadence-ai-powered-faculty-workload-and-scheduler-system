import { PencilSimple, Trash } from '@phosphor-icons/react'
import type { Ability } from '#/lib/auth'
import { Can } from '#/components/common/Can'
import { Button } from '#/components/ui/button'

type Props = {
  /** Read by screen readers after "Edit"/"Delete". */
  name: string
  editAbility: Ability
  deleteAbility: Ability
  onEdit: () => void
  onDelete: () => void
}

export function RowActions({ name, editAbility, deleteAbility, onEdit, onDelete }: Props) {
  return (
    <div className="flex justify-end gap-1">
      <Can ability={editAbility}>
        <Button variant="ghost" size="sm" onClick={onEdit}>
          <PencilSimple /> Edit<span className="sr-only"> {name}</span>
        </Button>
      </Can>
      <Can ability={deleteAbility}>
        <Button variant="ghost" size="sm" onClick={onDelete}>
          <Trash /> Delete<span className="sr-only"> {name}</span>
        </Button>
      </Can>
    </div>
  )
}
