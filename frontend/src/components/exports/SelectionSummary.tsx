import { Button } from '#/components/ui/button'
import type { Selection } from '#/components/common/CheckboxList'

type Props<K> = {
  selected: Selection<K>
  /** Shown when nothing is picked. */
  emptyText: string
  onClear: () => void
}

/** "3 selected: A, B, C…" with a Clear button. */
export function SelectionSummary<K>({ selected, emptyText, onClear }: Props<K>) {
  const names = [...selected.values()]
  return (
    <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
      <span>
        {names.length === 0
          ? emptyText
          : `${names.length} selected: ${names.slice(0, 3).join(', ')}${names.length > 3 ? '…' : ''}`}
      </span>
      {names.length > 0 && (
        <Button variant="ghost" size="sm" onClick={onClear}>Clear</Button>
      )}
    </div>
  )
}
