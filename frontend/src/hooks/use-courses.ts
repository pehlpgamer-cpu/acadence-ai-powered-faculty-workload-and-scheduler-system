import { courseApi, courseKeys, type CourseInput } from '#/lib/courses'
import { courseOfferingKeys } from '#/lib/course-offerings'
import { useInvalidatingMutation } from '#/hooks/use-invalidating-mutation'

// Offerings embed course details, so they refetch too.
const keys = [courseKeys.all, courseOfferingKeys.all]

export function useSaveCourse(id: string | null) {
  return useInvalidatingMutation(keys, (input: CourseInput) =>
    id ? courseApi.update(id, input) : courseApi.create(input),
  )
}

export function useDeleteCourse() {
  return useInvalidatingMutation(keys, (id: string) => courseApi.remove(id), { successMessage: 'Course deleted', notifyValidation: true })
}
