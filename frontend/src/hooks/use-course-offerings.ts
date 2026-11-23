import {
  courseOfferingApi,
  courseOfferingKeys,
  type CourseOfferingInput,
} from '#/lib/course-offerings'
import { useInvalidatingMutation } from '#/hooks/use-invalidating-mutation'

const keys = [courseOfferingKeys.all]

export function useSaveCourseOffering(id: string | null, termId: string) {
  return useInvalidatingMutation(keys, (input: CourseOfferingInput) =>
    id ? courseOfferingApi.update(id, input) : courseOfferingApi.create(termId, input),
  )
}

export function useDeleteCourseOffering() {
  return useInvalidatingMutation(keys, (id: string) => courseOfferingApi.remove(id), { successMessage: 'Course offering deleted', notifyValidation: true })
}
