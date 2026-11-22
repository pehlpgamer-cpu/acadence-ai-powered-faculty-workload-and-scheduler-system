import { useMutation, useQuery } from '@tanstack/react-query'
import {
  exportVersionsQueryOptions,
  scheduleExportApi,
  termFacultyQueryOptions,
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
    mutationFn: (input: FacultyExportInput) => scheduleExportApi.faculty(termId, input),
  })
}

export function useSectionExport(termId: string) {
  return useMutation({
    mutationFn: (input: SectionExportInput) => scheduleExportApi.sections(termId, input),
  })
}

export function useCompleteExport(termId: string) {
  return useMutation({
    mutationFn: (version?: number) => scheduleExportApi.complete(termId, version),
  })
}
