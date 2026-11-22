import type { ReactNode } from 'react'
import type { Building } from '#/lib/buildings'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '#/components/ui/table'

type Props = {
  buildings: Building[]
  /** Row actions; omit to hide the column (e.g. read-only roles). */
  renderActions?: (building: Building) => ReactNode
}

const isHttpUrl = (url: string | null): url is string => !!url && /^https?:\/\//i.test(url)

export function BuildingsTable({ buildings, renderActions }: Props) {
  const columns = renderActions ? 5 : 4
  return (
    <div className="overflow-x-auto rounded-md border">
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Name</TableHead>
            <TableHead>Floors</TableHead>
            <TableHead>Rooms</TableHead>
            <TableHead>Location</TableHead>
            {renderActions && <TableHead className="text-right">Actions</TableHead>}
          </TableRow>
        </TableHeader>
        <TableBody>
          {buildings.length === 0 ? (
            <TableRow>
              <TableCell colSpan={columns} className="h-24 text-center text-muted-foreground">
                No buildings found.
              </TableCell>
            </TableRow>
          ) : (
            buildings.map((b) => (
              <TableRow key={b.id}>
                <TableCell className="font-medium">{b.name}</TableCell>
                <TableCell>{b.floors}</TableCell>
                <TableCell>{b.rooms}</TableCell>
                <TableCell>
                  {isHttpUrl(b.google_map_link) ? (
                    <a className="underline" href={b.google_map_link} target="_blank" rel="noreferrer">
                      View map
                    </a>
                  ) : (
                    '—'
                  )}
                </TableCell>
                {renderActions && <TableCell className="text-right">{renderActions(b)}</TableCell>}
              </TableRow>
            ))
          )}
        </TableBody>
      </Table>
    </div>
  )
}
