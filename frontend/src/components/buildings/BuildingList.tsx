import { useQuery } from '@tanstack/react-query'
import { errorMessage } from '#/lib/api'
import { buildingsQueryOptions, type Building, type BuildingFilters } from '#/lib/buildings'
import { Abilities } from '#/lib/auth'
import { useCan } from '#/hooks/use-auth'
import { FormAlert } from '#/components/common/FormAlert'
import { Pager } from '#/components/common/Pager'
import { SearchInput } from '#/components/common/SearchInput'
import { BuildingsTable } from '#/components/buildings/BuildingsTable'
import { BuildingRowActions } from '#/components/buildings/BuildingRowActions'
import { Card, CardContent } from '#/components/ui/card'
import { Skeleton } from '#/components/ui/skeleton'

type Props = {
  filters: BuildingFilters
  searchInput: string
  onSearchChange: (search: string) => void
  onPageChange: (page: number) => void
  onEdit: (building: Building) => void
  onDelete: (building: Building) => void
}

export function BuildingList({
  filters,
  searchInput,
  onSearchChange,
  onPageChange,
  onEdit,
  onDelete,
}: Props) {
  const query = useQuery(buildingsQueryOptions(filters))
  const canUpdate = useCan(Abilities.BUILDINGS_UPDATE)
  const canDelete = useCan(Abilities.BUILDINGS_DELETE)
  const canManage = canUpdate || canDelete

  return (
    <Card>
      <CardContent className="space-y-5">
        <SearchInput
          aria-label="Search buildings"
          placeholder="Search buildings..."
          value={searchInput}
          onValueChange={onSearchChange}
        />
        {query.isPending ? (
          <div className="space-y-2" aria-label="Loading buildings">
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
          </div>
        ) : query.isError ? (
          <FormAlert message={errorMessage(query.error)} />
        ) : (
          <>
            <BuildingsTable
              buildings={query.data.data}
              renderActions={
                canManage
                  ? (b) => <BuildingRowActions building={b} onEdit={onEdit} onDelete={onDelete} />
                  : undefined
              }
            />
            <Pager
              page={query.data.current_page}
              lastPage={query.data.last_page}
              total={query.data.total}
              noun="buildings"
              disabled={query.isFetching}
              onPageChange={onPageChange}
            />
          </>
        )}
      </CardContent>
    </Card>
  )
}
