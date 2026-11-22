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

export type ExportRunStatus = 'queued' | 'running' | 'completed' | 'failed'

/** Row from ExportRunController@show. */
export type ExportRun = {
  id: string
  scope: 'complete'
  status: ExportRunStatus
  filename: string | null
  error: string | null
}

const finished = (status?: ExportRunStatus) => status === 'completed' || status === 'failed'

/** Polls every 2 s until the run completes or fails. */
export const exportRunQueryOptions = (id: string) =>
  queryOptions({
    queryKey: ['export-runs', id],
    queryFn: async () => (await api.get<ExportRun>(`/export-runs/${id}`)).data,
    refetchInterval: (query) => (finished(query.state.data?.status) ? false : 2000),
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
  /** The complete workbook is built by the queue; this returns the run to poll. */
  queueComplete: async (termId: string, version?: number) =>
    (await api.post<{ id: string; status: ExportRunStatus }>(`/academic-terms/${termId}/export-runs`, { scope: 'complete', version })).data,
  downloadRun: (run: ExportRun) =>
    downloadFile(`/export-runs/${run.id}/download`, {}, run.filename ?? 'export.xlsx'),
}

/** Export errors are about the request as a whole, so show the server's first message. */
export const exportErrorMessage = (error: unknown) =>
  Object.values(fieldErrors(error))[0] ?? errorMessage(error)
