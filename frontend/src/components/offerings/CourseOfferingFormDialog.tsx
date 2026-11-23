import { useQuery } from '@tanstack/react-query'
import { api, type Page } from '#/lib/api'
import { courseLabel, courseOptionsQueryOptions } from '#/lib/courses'
import { collegeSectionOptionsQueryOptions } from '#/lib/college-sections'
import { parseCourseOfferingForm, type CourseOffering } from '#/lib/course-offerings'
import { useSaveCourseOffering } from '#/hooks/use-course-offerings'
import { useFormSubmit } from '#/hooks/use-form-submit'
import { FormAlert } from '#/components/common/FormAlert'
import { FormField } from '#/components/common/FormField'
import { FormDialog } from '#/components/common/FormDialog'
import { SelectField } from '#/components/common/SelectField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'

type Props = {
  open: boolean
  termId: string
  /** null = create, offering = edit */
  offering: CourseOffering | null
  onOpenChange: (open: boolean) => void
}

export function CourseOfferingFormDialog({ open, termId, offering, onOpenChange }: Props) {
  return (
    <FormDialog
      open={open}
      onOpenChange={onOpenChange}
      title={offering ? 'Edit offering' : 'Offer a course'}
      description="One course for one section. Offer it again to add another section."
    >
      <CourseOfferingForm
        key={offering?.id ?? 'new'}
        termId={termId}
        offering={offering}
        onSaved={() => onOpenChange(false)}
      />
    </FormDialog>
  )
}

type FormProps = { termId: string; offering: CourseOffering | null; onSaved: () => void }

function CourseOfferingForm({ termId, offering, onSaved }: FormProps) {
  const courses = useQuery(courseOptionsQueryOptions())
  const sections = useQuery(collegeSectionOptionsQueryOptions(termId))
  const roomTypes = useQuery({
    queryKey: ['room-types', 'options'],
    queryFn: async () => {
      const types: { id: string; type: string }[] = []
      let page = 1
      let lastPage = 1
      do {
        const { data } = await api.get<Page<{ id: string; type: string }>>('/room-types', { params: { page } })
        types.push(...data.data)
        lastPage = data.last_page
        page++
      } while (page <= lastPage)
      return types
    },
  })
  const save = useSaveCourseOffering(offering?.id ?? null, termId)
  const { errors, formError, onSubmit } = useFormSubmit(save, parseCourseOfferingForm, onSaved)

  return (
    <form onSubmit={onSubmit} noValidate>
      <FieldGroup>
        <FormAlert message={formError} />
        <SelectField
          name="course_id"
          label="Course"
          placeholder={courses.isPending ? 'Loading courses…' : 'Pick a course'}
          disabled={courses.isPending}
          options={(courses.data ?? []).map((c) => ({ value: c.id, label: courseLabel(c) }))}
          defaultValue={offering?.course_id ?? ''}
          error={errors.course_id}
        />
        <SelectField
          name="college_section_id"
          label="Section"
          placeholder={sections.isPending ? 'Loading sections…' : 'Pick a section'}
          disabled={sections.isPending}
          options={(sections.data ?? []).map((s) => ({ value: s.id, label: s.label }))}
          defaultValue={offering?.college_section_id ?? ''}
          description={offering ? 'Course and section lock once workload is linked to the offering.' : undefined}
          error={errors.college_section_id}
        />
        <SelectField
          name="required_room_type_id"
          label="Required room type"
          placeholder="No specific room type"
          disabled={!roomTypes.isSuccess}
          options={(roomTypes.data ?? []).map((type) => ({ value: type.id, label: type.type }))}
          defaultValue={offering?.required_room_type_id ?? ''}
          error={errors.required_room_type_id}
        />
        <FormField name="exception_reason" label="Off-cycle reason" maxLength={500}
          description="Required when the course does not match this section's curriculum, year or semester."
          defaultValue={offering?.exception_reason ?? ''} error={errors.exception_reason} />
        <SubmitButton className="w-full" pending={save.isPending} pendingLabel="Saving…" disabled={!roomTypes.isSuccess}>
          Save offering
        </SubmitButton>
      </FieldGroup>
    </form>
  )
}
