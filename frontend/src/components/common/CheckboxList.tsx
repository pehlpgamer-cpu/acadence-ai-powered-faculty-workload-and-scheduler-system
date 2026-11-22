import type { ReactNode } from 'react'
import { Checkbox } from '#/components/ui/checkbox'
import { Label } from '#/components/ui/label'

export type Selection<K> = ReadonlyMap<K, string>

type Props<T, K extends string | number> = {
  /** Unique prefix for checkbox ids on the page. */
  idPrefix: string
  items: T[]
  selected: Selection<K>
  itemKey: (item: T) => K
  itemLabel: (item: T) => string
  /** Secondary text on the right, e.g. a designation. */
  itemMeta?: (item: T) => ReactNode
  empty: string
  onChange: (next: Selection<K>) => void
}

/**
 * Checklist with a "select everything shown" row. The selection is a Map (key → label),
 * so picks made on other pages or under other filters are kept and can still be named.
 */
export function CheckboxList<T, K extends string | number>({
  idPrefix,
  items,
  selected,
  itemKey,
  itemLabel,
  itemMeta,
  empty,
  onChange,
}: Props<T, K>) {
  if (items.length === 0) return <p className="text-sm text-muted-foreground">{empty}</p>

  const toggle = (rows: T[], checked: boolean) => {
    const next = new Map(selected)
    for (const row of rows) {
      if (checked) next.set(itemKey(row), itemLabel(row))
      else next.delete(itemKey(row))
    }
    onChange(next)
  }
  const allShown = items.every((item) => selected.has(itemKey(item)))

  return (
    <ul className="divide-y rounded-md border">
      <li className="flex items-center gap-3 bg-muted/50 px-3 py-2">
        <Checkbox id={`${idPrefix}-all`} checked={allShown} onCheckedChange={(checked) => toggle(items, checked)} />
        <Label htmlFor={`${idPrefix}-all`}>Select everything shown</Label>
      </li>
      {items.map((item) => {
        const id = `${idPrefix}-${itemKey(item)}`
        return (
          <li key={itemKey(item)} className="flex items-center gap-3 px-3 py-2">
            <Checkbox id={id} checked={selected.has(itemKey(item))} onCheckedChange={(checked) => toggle([item], checked)} />
            <Label htmlFor={id} className="flex flex-1 flex-wrap justify-between gap-2 font-normal">
              <span>{itemLabel(item)}</span>
              {itemMeta && <span className="text-muted-foreground">{itemMeta(item)}</span>}
            </Label>
          </li>
        )
      })}
    </ul>
  )
}
