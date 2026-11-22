import { CalendarBlank } from '@phosphor-icons/react'
import { termLabel } from '#/lib/academic-terms'
import { useSelectTerm, useSelectedTerm } from '#/hooks/use-academic-terms'
import { TermStatusBadge } from '#/components/academic-terms/TermStatusBadge'
import { Badge } from '#/components/ui/badge'
import { Skeleton } from '#/components/ui/skeleton'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '#/components/ui/select'

/** Header control that scopes term-based pages through the ?term= search param. */
export function TermSelect() {
  const { canList, isPending, isError, terms, selected } = useSelectedTerm()
  const selectTerm = useSelectTerm()

  if (!canList) return null
  if (isPending) return <Skeleton className="h-7 w-52" />
  if (isError) return <Badge variant="destructive">Terms unavailable</Badge>
  if (terms.length === 0) return <Badge variant="outline">No academic terms</Badge>

  const items = terms.map((term) => ({ value: term.id, label: termLabel(term) }))

  return (
    <Select
      items={items}
      value={selected?.id ?? null}
      onValueChange={(value) => {
        if (typeof value === 'string') selectTerm(value)
      }}
    >
      <SelectTrigger size="sm" aria-label="Academic term" className="min-w-52">
        <CalendarBlank aria-hidden />
        <SelectValue placeholder="Select a term" />
      </SelectTrigger>
      <SelectContent align="end">
        {terms.map((term) => (
          <SelectItem key={term.id} value={term.id}>
            {termLabel(term)}
            <TermStatusBadge status={term.status} />
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}
