import { useMutation, useQuery } from '@tanstack/react-query'
import {
  exportVersionsQueryOptions,
  scheduleExportApi,
  termFacultyQueryOptions,
  type FacultyExportInput,
} from '#/lib/schedule-exports'

export function useExportVersions(termId: string) {
  return useQuery(exportVersionsQueryOptions(termId))
}

export function useTermFaculty(termId: string, page: number) {
  return useQuery(termFacultyQueryOptions(termId, page))
}

export function useFacultyExport(termId: string) {
  return useMutation({
    mutationFn: (input: FacultyExportInput) => scheduleExportApi.faculty(termId, input),
  })
}
