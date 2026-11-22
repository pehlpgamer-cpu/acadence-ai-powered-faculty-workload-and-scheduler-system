import { minutesToHours } from '#/lib/duration'
import { parseCourseForm, semesterOptions, yearOptions, type Course } from '#/lib/courses'
import { useSaveCourse } from '#/hooks/use-courses'
import { useFormSubmit } from '#/hooks/use-form-submit'
import { FormAlert } from '#/components/common/FormAlert'
import { FormDialog } from '#/components/common/FormDialog'
import { FormField } from '#/components/common/FormField'
import { SelectField } from '#/components/common/SelectField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'

type Props = {
  open: boolean
  /** null = create, Course = edit */
  course: Course | null
  onOpenChange: (open: boolean) => void
}

export function CourseFormDialog({ open, course, onOpenChange }: Props) {
  return (
    <FormDialog
      open={open}
      onOpenChange={onOpenChange}
      title={course ? 'Edit course' : 'Add course'}
      description="Catalog details. Contact time is hours per week."
    >
      <CourseForm key={course?.id ?? 'new'} course={course} onSaved={() => onOpenChange(false)} />
    </FormDialog>
  )
}

function CourseForm({ course, onSaved }: { course: Course | null; onSaved: () => void }) {
  const save = useSaveCourse(course?.id ?? null)
  const { errors, formError, onSubmit } = useFormSubmit(save, parseCourseForm, onSaved)

  return (
    <form onSubmit={onSubmit} noValidate>
      <FieldGroup>
        <FormAlert message={formError} />
        <div className="grid grid-cols-3 gap-4">
          <div className="col-span-2">
            <FormField
              name="course_code"
              label="Code"
              placeholder="IT 301"
              maxLength={32}
              defaultValue={course?.course_code}
              error={errors.course_code}
            />
          </div>
          <FormField
            name="units"
            label="Units"
            type="number"
            min={0}
            max={12}
            defaultValue={course?.units ?? 3}
            error={errors.units}
          />
        </div>
        <FormField
          name="course_description"
          label="Description"
          maxLength={255}
          defaultValue={course?.course_description}
          error={errors.course_description}
        />
        <div className="grid grid-cols-2 gap-4">
          <SelectField
            name="college_year"
            label="Year level"
            placeholder="Pick a year"
            options={yearOptions}
            defaultValue={course ? String(course.college_year) : ''}
            error={errors.college_year}
          />
          <SelectField
            name="semester"
            label="Semester"
            placeholder="Pick a semester"
            options={semesterOptions}
            defaultValue={course ? String(course.semester) : ''}
            error={errors.semester}
          />
        </div>
        <div className="grid grid-cols-3 gap-4">
          <FormField
            name="lecture_hours"
            label="Lecture h/wk"
            type="number"
            min={0}
            step={0.25}
            defaultValue={course ? minutesToHours(course.lecture_minutes) : 3}
            error={errors.lecture_minutes}
          />
          <FormField
            name="laboratory_hours"
            label="Lab h/wk"
            type="number"
            min={0}
            step={0.25}
            defaultValue={course ? minutesToHours(course.laboratory_minutes) : 0}
            error={errors.laboratory_minutes}
          />
          <FormField
            name="total_hours"
            label="Total hours"
            type="number"
            min={0}
            step={0.5}
            defaultValue={course ? minutesToHours(course.total_minutes) : 54}
            error={errors.total_minutes}
          />
        </div>
        <SubmitButton className="w-full" pending={save.isPending} pendingLabel="Saving…">
          Save course
        </SubmitButton>
      </FieldGroup>
    </form>
  )
}
