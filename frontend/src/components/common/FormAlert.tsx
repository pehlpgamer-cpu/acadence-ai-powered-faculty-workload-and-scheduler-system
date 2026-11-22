import { WarningCircle } from '@phosphor-icons/react'
import { Alert, AlertDescription } from '#/components/ui/alert'

export function FormAlert({ message }: { message?: string | null }) {
  if (!message) return null
  return (
    <Alert variant="destructive">
      <WarningCircle />
      <AlertDescription>{message}</AlertDescription>
    </Alert>
  )
}
