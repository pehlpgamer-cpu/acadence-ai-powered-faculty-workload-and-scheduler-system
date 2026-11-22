import { useQuery } from '@tanstack/react-query'
import { courseLabel, courseOptionsQueryOptions } from '#/lib/courses'
import { collegeSectionOptionsQueryOptions } from '#/lib/college-sections'
import { parseCourseOfferingForm, type CourseOffering } from '#/lib/course-offerings'
import { useSaveCourseOffering } from '#/hooks/use-course-offerings'
import { useFormSubmit } from '#/hooks/use-form-submit'
import { FormAlert } from '#/components/common/FormAlert'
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
          description={offering ? 'Course and section lock once the offering is scheduled.' : undefined}
          error={errors.college_section_id}
        />
        <SubmitButton className="w-full" pending={save.isPending} pendingLabel="Saving…">
          Save offering
        </SubmitButton>
      </FieldGroup>
    </form>
  )
}
