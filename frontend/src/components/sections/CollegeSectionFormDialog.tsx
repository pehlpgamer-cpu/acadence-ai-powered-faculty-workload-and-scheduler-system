import { useQuery } from '@tanstack/react-query'
import { yearOptions } from '#/lib/courses'
import { parseCollegeSectionForm, type CollegeSection } from '#/lib/college-sections'
import { programsQueryOptions } from '#/lib/programs'
import { useSaveCollegeSection } from '#/hooks/use-college-sections'
import { useFormSubmit } from '#/hooks/use-form-submit'
import { FormAlert } from '#/components/common/FormAlert'
import { FormDialog } from '#/components/common/FormDialog'
import { FormField } from '#/components/common/FormField'
import { SelectField } from '#/components/common/SelectField'
import { SubmitButton } from '#/components/common/SubmitButton'
import { FieldGroup } from '#/components/ui/field'

type Props = {
  open: boolean
  termId: string
  /** null = create, section = edit */
  section: CollegeSection | null
  onOpenChange: (open: boolean) => void
}

export function CollegeSectionFormDialog({ open, termId, section, onOpenChange }: Props) {
  return (
    <FormDialog
      open={open}
      onOpenChange={onOpenChange}
      title={section ? `Edit ${section.label}` : 'Add section'}
      description="Sections belong to the term selected in the header."
    >
      <CollegeSectionForm
        key={section?.id ?? 'new'}
        termId={termId}
        section={section}
        onSaved={() => onOpenChange(false)}
      />
    </FormDialog>
  )
}

type FormProps = { termId: string; section: CollegeSection | null; onSaved: () => void }

function CollegeSectionForm({ termId, section, onSaved }: FormProps) {
  const programs = useQuery(programsQueryOptions())
  const save = useSaveCollegeSection(section?.id ?? null, termId)
  const { errors, formError, onSubmit } = useFormSubmit(save, parseCollegeSectionForm, onSaved)
  const programOptions = (programs.data ?? []).map((p) => ({ value: p.id, label: `${p.code} · ${p.name}` }))

  return (
    <form onSubmit={onSubmit} noValidate>
      <FieldGroup>
        <FormAlert message={formError} />
        <SelectField
          name="program_id"
          label="Program"
          placeholder={programs.isPending ? 'Loading programs…' : 'Pick a program'}
          disabled={programs.isPending}
          options={programOptions}
          defaultValue={section?.program_id ?? ''}
          error={errors.program_id}
        />
        <div className="grid grid-cols-2 gap-4">
          <SelectField
            name="college_year"
            label="Year level"
            placeholder="Pick a year"
            options={yearOptions}
            defaultValue={section ? String(section.college_year) : ''}
            error={errors.college_year}
          />
          <FormField
            name="student_quantity"
            label="Students"
            type="number"
            min={0}
            max={1000}
            defaultValue={section?.student_quantity ?? 40}
            error={errors.student_quantity}
          />
        </div>
        <div className="grid grid-cols-2 gap-4">
          <FormField
            name="section_code"
            label="Section code"
            placeholder="F3"
            maxLength={8}
            description="Shown in the label, e.g. BSIT 3-F3."
            defaultValue={section?.section_code}
            error={errors.section_code}
          />
          <FormField
            name="section_number"
            label="Sort order"
            type="number"
            min={1}
            max={99}
            defaultValue={section?.section_number ?? 1}
            error={errors.section_number}
          />
        </div>
        <SubmitButton className="w-full" pending={save.isPending} pendingLabel="Saving…">
          Save section
        </SubmitButton>
      </FieldGroup>
    </form>
  )
}
