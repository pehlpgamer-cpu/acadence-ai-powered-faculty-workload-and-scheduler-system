import {
  collegeSectionApi,
  collegeSectionKeys,
  type CollegeSectionInput,
} from '#/lib/college-sections'
import { courseOfferingKeys } from '#/lib/course-offerings'
import { useInvalidatingMutation } from '#/hooks/use-invalidating-mutation'

// Offerings embed the section label, so they refetch too.
const keys = [collegeSectionKeys.all, courseOfferingKeys.all]

export function useSaveCollegeSection(id: string | null, termId: string) {
  return useInvalidatingMutation(keys, (input: CollegeSectionInput) =>
    id ? collegeSectionApi.update(id, input) : collegeSectionApi.create(termId, input),
  )
}

export function useDeleteCollegeSection() {
  return useInvalidatingMutation(keys, (id: string) => collegeSectionApi.remove(id), { successMessage: 'Section deleted', notifyValidation: true })
}
