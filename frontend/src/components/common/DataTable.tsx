import type { ReactNode } from 'react'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '#/components/ui/table'

export type Column<T> = {
  key: string
  header: ReactNode
  cell: (row: T) => ReactNode
  className?: string
}

type Props<T> = {
  columns: Column<T>[]
  rows: T[]
  rowKey: (row: T) => string
  emptyMessage: string
  /** Row actions; omit to hide the column (read-only roles, archived terms). */
  renderActions?: (row: T) => ReactNode
}

/** Bordered, horizontally scrollable table with an empty state. */
export function DataTable<T>({ columns, rows, rowKey, emptyMessage, renderActions }: Props<T>) {
  const span = columns.length + (renderActions ? 1 : 0)
  return (
    <div className="min-w-0 overflow-hidden rounded-md border">
      <Table>
        <TableHeader className="bg-muted">
          <TableRow>
            {columns.map((column) => (
              <TableHead scope="col" key={column.key} className={column.className}>
                {column.header}
              </TableHead>
            ))}
            {renderActions && <TableHead scope="col" className="text-right">Actions</TableHead>}
          </TableRow>
        </TableHeader>
        <TableBody>
          {rows.length === 0 ? (
            <TableRow>
              <TableCell colSpan={span} className="h-24 text-center text-muted-foreground">
                {emptyMessage}
              </TableCell>
            </TableRow>
          ) : (
            rows.map((row) => (
              <TableRow key={rowKey(row)} className="even:bg-muted/40">
                {columns.map((column) => (
                  <TableCell key={column.key} className={column.className}>
                    {column.cell(row)}
                  </TableCell>
                ))}
                {renderActions && <TableCell className="text-right">{renderActions(row)}</TableCell>}
              </TableRow>
            ))
          )}
        </TableBody>
      </Table>
    </div>
  )
}
