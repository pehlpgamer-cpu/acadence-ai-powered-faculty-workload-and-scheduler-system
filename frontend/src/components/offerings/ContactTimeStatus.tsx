import { formatMinutes } from '#/lib/duration'
import { Badge } from '#/components/ui/badge'

type Props = { required: number; scheduled: number }

/** Scheduled vs required weekly contact time of one offering. */
export function ContactTimeStatus({ required, scheduled }: Props) {
  if (required === 0) return <Badge variant="outline">No contact time</Badge>
  const difference = scheduled - required
  if (difference === 0) return <Badge variant="secondary">Complete</Badge>
  if (difference < 0) return <Badge variant="outline">{formatMinutes(-difference)} to schedule</Badge>
  return <Badge variant="destructive">{formatMinutes(difference)} over</Badge>
}
