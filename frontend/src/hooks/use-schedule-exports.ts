import { useState } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import {
  exportRunQueryOptions,
  exportVersionsQueryOptions,
  scheduleExportApi,
  termFacultyQueryOptions,
  type ExportRun,
  type FacultyExportInput,
  type SectionExportInput,
} from '#/lib/schedule-exports'

export function useExportVersions(termId: string) {
  return useQuery(exportVersionsQueryOptions(termId))
}

export function useTermFaculty(termId: string, page: number) {
  return useQuery(termFacultyQueryOptions(termId, page))
}

export function useFacultyExport(termId: string) {
  return useMutation({
    meta: { successMessage: 'Workload workbook downloaded' },
    mutationFn: (input: FacultyExportInput) => scheduleExportApi.faculty(termId, input),
  })
}

export function useSectionExport(termId: string) {
  return useMutation({
    meta: { successMessage: 'Workload workbook downloaded' },
    mutationFn: (input: SectionExportInput) => scheduleExportApi.sections(termId, input),
  })
}

/** Queue the complete workbook, then follow the run until it can be downloaded. */
export function useCompleteExport(termId: string) {
  const [runId, setRunId] = useState<string>()
  const queue = useMutation({
    meta: { successMessage: 'Workload export queued' },
    mutationFn: (version?: number) => scheduleExportApi.queueComplete(termId, version),
    onSuccess: ({ id }) => setRunId(id),
  })
  const run = useQuery({ ...exportRunQueryOptions(runId ?? ''), enabled: runId !== undefined })
  const download = useMutation({ meta: { successMessage: 'Workload workbook downloaded' }, mutationFn: (current: ExportRun) => scheduleExportApi.downloadRun(current) })

  return { queue, run, download }
}
