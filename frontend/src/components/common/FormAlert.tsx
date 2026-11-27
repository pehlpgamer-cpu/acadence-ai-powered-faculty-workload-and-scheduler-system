import { WarningCircle } from '@phosphor-icons/react'
import { Alert, AlertDescription } from '#/components/ui/alert'

export function FormAlert({ message, details = [] }: { message?: string | null; details?: string[] }) {
  if (!message) return null
  return (
    <Alert variant="destructive">
      <WarningCircle />
      <AlertDescription>
        {message}
        {details.length > 0 && (
          <ul className="mt-1 list-disc space-y-1 pl-5">
            {details.map((detail) => <li key={detail}>{detail}</li>)}
          </ul>
        )}
      </AlertDescription>
    </Alert>
  )
}
