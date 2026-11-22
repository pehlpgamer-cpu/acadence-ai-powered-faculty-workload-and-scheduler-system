import type { AcademicTermStatus } from '#/lib/academic-terms'
import { Badge } from '#/components/ui/badge'

/** Only archived terms get a badge; active is the normal state. */
export function TermStatusBadge({ status }: { status: AcademicTermStatus }) {
  if (status !== 'archived') return null
  return <Badge variant="secondary">Archived</Badge>
}
