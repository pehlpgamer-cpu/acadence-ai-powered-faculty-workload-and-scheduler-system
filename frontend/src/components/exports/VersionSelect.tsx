import { SelectField } from '#/components/common/SelectField'
import { useExportVersions } from '#/hooks/use-schedule-exports'
import { versionLabel } from '#/lib/schedule-exports'

type Props = {
  /** Unique per page: several export cards can sit side by side. */
  id: string
  termId: string
  value: string
  onValueChange: (value: string) => void
}

/** Schedule version to export; empty means the latest published version. */
export function VersionSelect({ id, termId, value, onValueChange }: Props) {
  const versions = useExportVersions(termId)

  return (
    <SelectField
      id={id}
      name="version"
      label="Schedule version"
      placeholder="Latest published"
      value={value}
      onChange={(event) => onValueChange(event.target.value)}
      disabled={versions.isPending}
      options={(versions.data ?? []).map((v) => ({ value: String(v.id), label: versionLabel(v) }))}
      description="Drafts export their current, unpublished data."
    />
  )
}
