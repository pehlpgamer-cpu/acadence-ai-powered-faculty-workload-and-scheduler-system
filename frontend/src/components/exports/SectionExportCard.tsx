import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import type { Selection } from '#/components/common/CheckboxList'
import { FilterSelect } from '#/components/common/FilterSelect'
import { FormAlert } from '#/components/common/FormAlert'
import { DownloadButton } from '#/components/exports/DownloadButton'
import { SectionPicker } from '#/components/exports/SectionPicker'
import { SelectionSummary } from '#/components/exports/SelectionSummary'
import { VersionSelect } from '#/components/exports/VersionSelect'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '#/components/ui/card'
import { useSectionExport } from '#/hooks/use-schedule-exports'
import { yearOptions } from '#/lib/courses'
import { programsQueryOptions } from '#/lib/programs'
import { exportErrorMessage } from '#/lib/schedule-exports'

/**
 * Exports class timetables per section. Pick sections, or leave none picked to export every
 * section matching the program/year filters (e.g. all BSIT third-year sections).
 */
export function SectionExportCard({ termId }: { termId: string }) {
  const [version, setVersion] = useState('')
  const [programId, setProgramId] = useState('')
  const [year, setYear] = useState('')
  const [selected, setSelected] = useState<Selection<string>>(new Map())
  const programs = useQuery(programsQueryOptions())
  const exporter = useSectionExport(termId)

  const picked = selected.size > 0
  const canExport = picked || programId !== '' || year !== ''
  const filterLabel = [
    programs.data?.find((p) => p.id === programId)?.code ?? 'all programs',
    yearOptions.find((o) => o.value === year)?.label ?? 'all years',
  ].join(', ')

  return (
    <Card>
      <CardHeader>
        <CardTitle>Section timetables</CardTitle>
        <CardDescription>
          One sheet per section with its classes, instructors and rooms, plus the course and units
          table. Faculty research and workload sheets are left out.
        </CardDescription>
      </CardHeader>
      <CardContent className="space-y-5">
        <VersionSelect id="section-version" termId={termId} value={version} onValueChange={setVersion} />
        <div className="flex flex-wrap gap-3">
          <FilterSelect
            label="Program"
            value={programId}
            allLabel="All programs"
            options={(programs.data ?? []).map((p) => ({ value: p.id, label: p.code }))}
            onValueChange={setProgramId}
          />
          <FilterSelect label="Year level" value={year} allLabel="All years" options={yearOptions} onValueChange={setYear} />
        </div>
        <SectionPicker
          key={`${programId}:${year}`}
          termId={termId}
          programId={programId}
          year={year}
          selected={selected}
          onChange={setSelected}
        />
        {exporter.isError && <FormAlert message={exportErrorMessage(exporter.error)} />}
      </CardContent>
      <CardFooter className="flex flex-wrap items-center justify-between gap-3">
        <SelectionSummary
          selected={selected}
          emptyText={canExport ? `Every section matching: ${filterLabel}` : 'Pick a program, a year level or sections'}
          onClear={() => setSelected(new Map())}
        />
        <DownloadButton
          label="Download .xlsx"
          pending={exporter.isPending}
          disabled={!canExport}
          onClick={() =>
            exporter.mutate({
              version: version ? Number(version) : undefined,
              ...(picked
                ? { sectionIds: [...selected.keys()] }
                : { programId: programId || undefined, collegeYear: year ? Number(year) : undefined }),
            })
          }
        />
      </CardFooter>
    </Card>
  )
}
