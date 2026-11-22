import type { ReactNode } from 'react'
import { CalendarBlank, Lock } from '@phosphor-icons/react'
import { errorMessage } from '#/lib/api'
import { termLabel, type AcademicTerm } from '#/lib/academic-terms'
import { useSelectedTerm } from '#/hooks/use-academic-terms'
import { FormAlert } from '#/components/common/FormAlert'
import { ListSkeleton } from '#/components/common/QueryContent'
import { Alert, AlertDescription } from '#/components/ui/alert'
import {
  Empty,
  EmptyDescription,
  EmptyHeader,
  EmptyMedia,
  EmptyTitle,
} from '#/components/ui/empty'

type Props = {
  /** Receives the term picked in the header and whether it is read-only. */
  children: (term: AcademicTerm, readOnly: boolean) => ReactNode
}

/** Renders term-scoped content once a term is selected. */
export function TermScope({ children }: Props) {
  const { canList, isPending, isError, error, selected } = useSelectedTerm()

  if (!canList) return <FormAlert message="You do not have permission to view academic terms." />
  if (isPending) return <ListSkeleton label="Loading academic terms" />
  if (isError) return <FormAlert message={errorMessage(error)} />
  if (!selected) {
    return (
      <Empty className="border">
        <EmptyHeader>
          <EmptyMedia variant="icon">
            <CalendarBlank />
          </EmptyMedia>
          <EmptyTitle>No academic term yet</EmptyTitle>
          <EmptyDescription>An administrator needs to create an academic term first.</EmptyDescription>
        </EmptyHeader>
      </Empty>
    )
  }

  const readOnly = selected.status === 'archived'
  return (
    <>
      {readOnly && (
        <Alert>
          <Lock />
          <AlertDescription>
            {termLabel(selected)} is archived, so its records are read-only.
          </AlertDescription>
        </Alert>
      )}
      {children(selected, readOnly)}
    </>
  )
}
