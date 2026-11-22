import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { api, errorMessage, fieldErrors, type Page } from '#/lib/api'
import { downloadFile } from '#/lib/download'

export type ScheduleVersionStatus = 'draft' | 'published' | 'archived'

/** Row from ScheduleVersionController@index. */
export type ScheduleVersionSummary = {
  id: number
  version: number
  status: ScheduleVersionStatus
}

/** Row from FacultyDesignationController@faculty. */
export type TermFaculty = {
  id: number
  name: string
  email: string
  designation_name: string | null
}

export type FacultyExportInput = {
  /** Schedule version id; omitted = latest published. */
  version?: number
  /** Omitted = the signed-in faculty member (self-service). */
  facultyIds?: number[]
}

export type SectionExportInput = {
  version?: number
  /** When set, only these sections; program and year still narrow the result. */
  sectionIds?: string[]
  programId?: string
  collegeYear?: number
}

export const versionLabel = (v: ScheduleVersionSummary) => `Version ${v.version} (${v.status})`

export const scheduleExportKeys = {
  // Under ['schedule-versions', termId] so publishing on the versions page refreshes it.
  versions: (termId: string) => ['schedule-versions', termId, 'export-options'] as const,
  faculty: (termId: string, page: number) => ['academic-terms', termId, 'faculty', page] as const,
}

export const exportVersionsQueryOptions = (termId: string) =>
  queryOptions({
    queryKey: scheduleExportKeys.versions(termId),
    queryFn: async () =>
      (await api.get<Page<ScheduleVersionSummary>>(`/academic-terms/${termId}/schedule-versions`)).data.data,
  })

export const termFacultyQueryOptions = (termId: string, page: number) =>
  queryOptions({
    queryKey: scheduleExportKeys.faculty(termId, page),
    queryFn: async () =>
      (await api.get<Page<TermFaculty>>(`/academic-terms/${termId}/faculty`, { params: { page } })).data,
    placeholderData: keepPreviousData,
  })

export const scheduleExportApi = {
  faculty: (termId: string, { version, facultyIds }: FacultyExportInput) =>
    downloadFile(
      `/academic-terms/${termId}/exports/faculty`,
      { version, faculty_ids: facultyIds },
      'faculty-timetables.xlsx',
    ),
  sections: (termId: string, { version, sectionIds, programId, collegeYear }: SectionExportInput) =>
    downloadFile(
      `/academic-terms/${termId}/exports/sections`,
      { version, section_ids: sectionIds, program_id: programId, college_year: collegeYear },
      'section-timetables.xlsx',
    ),
  complete: (termId: string, version?: number) =>
    downloadFile(`/academic-terms/${termId}/exports/complete`, { version }, 'complete-workload-schedule.xlsx'),
}

/** Export errors are about the request as a whole, so show the server's first message. */
export const exportErrorMessage = (error: unknown) =>
  Object.values(fieldErrors(error))[0] ?? errorMessage(error)
