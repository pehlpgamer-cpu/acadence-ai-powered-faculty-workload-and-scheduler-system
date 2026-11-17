import type { UseQueryResult } from '@tanstack/react-query'
import { MagnifyingGlass } from '@phosphor-icons/react'
import { errorMessage } from '#/lib/api'
import type { Building, BuildingPage } from '#/lib/buildings'
import { Button } from '#/components/ui/button'
import { Input } from '#/components/ui/input'
import { Card, CardContent } from '#/components/ui/card'
import { Alert, AlertDescription } from '#/components/ui/alert'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '#/components/ui/table'

type Props = {
  query: UseQueryResult<BuildingPage, Error>
  search: string
  page: number
  onSearchChange: (search: string) => void
  onPageChange: (page: number) => void
  onEdit: (building: Building) => void
  onDelete: (building: Building) => void
}

export function BuildingList({
  query,
  search,
  page,
  onSearchChange,
  onPageChange,
  onEdit,
  onDelete,
}: Props) {
  return (
    <Card>
      <CardContent className="space-y-5">
        <div className="relative max-w-sm">
          <MagnifyingGlass
            className="absolute top-2.5 left-3 text-muted-foreground"
            size={18}
          />
          <Input
            aria-label="Search buildings"
            className="pl-9"
            placeholder="Search buildings..."
            value={search}
            onChange={(e) => {
              onSearchChange(e.target.value)
            }}
          />
        </div>
        {query.isPending ? (
          <p>Loading buildings…</p>
        ) : query.isError ? (
          <Alert variant="destructive">
            <AlertDescription>
              {errorMessage(query.error)}{' '}
              {query.error && 'Please check your access or try again.'}
            </AlertDescription>
          </Alert>
        ) : (
          <>
            <div className="overflow-x-auto rounded-md border">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Floors</TableHead>
                    <TableHead>Rooms</TableHead>
                    <TableHead>Location</TableHead>
                    <TableHead className="text-right">Actions</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {query.data.data.length === 0 ? (
                    <TableRow>
                      <TableCell
                        colSpan={5}
                        className="h-24 text-center text-muted-foreground"
                      >
                        No buildings found.
                      </TableCell>
                    </TableRow>
                  ) : (
                    query.data.data.map((b) => (
                      <TableRow key={b.id}>
                        <TableCell className="font-medium">{b.name}</TableCell>
                        <TableCell>{b.floors}</TableCell>
                        <TableCell>{b.rooms}</TableCell>
                        <TableCell>
                          {b.google_map_link &&
                          /^https?:\/\//i.test(b.google_map_link) ? (
                            <a
                              className="underline"
                              href={b.google_map_link}
                              target="_blank"
                              rel="noreferrer"
                            >
                              View map
                            </a>
                          ) : (
                            '—'
                          )}
                        </TableCell>
                        <TableCell className="text-right">
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => onEdit(b)}
                          >
                            Edit<span className="sr-only"> {b.name}</span>
                          </Button>
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                              onDelete(b)
                            }}
                          >
                            Delete<span className="sr-only"> {b.name}</span>
                          </Button>
                        </TableCell>
                      </TableRow>
                    ))
                  )}
                </TableBody>
              </Table>
            </div>
            <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
              <span>
                {query.data.total} buildings · Page {query.data.current_page} of{' '}
                {query.data.last_page}
              </span>
              <div className="flex gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  disabled={page <= 1 || query.isFetching}
                  onClick={() => onPageChange(page - 1)}
                >
                  Previous
                </Button>
                <Button
                  variant="outline"
                  size="sm"
                  disabled={page >= query.data.last_page || query.isFetching}
                  onClick={() => onPageChange(page + 1)}
                >
                  Next
                </Button>
              </div>
            </div>
          </>
        )}
      </CardContent>
    </Card>
  )
}
