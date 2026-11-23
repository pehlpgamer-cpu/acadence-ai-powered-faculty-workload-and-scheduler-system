import { createFileRoute } from '@tanstack/react-router'
import { PageHeader } from '#/components/common/PageHeader'

export const Route = createFileRoute('/_app/about')({
  staticData: { title: 'About' },
  component: AboutPage,
})

function AboutPage() {
  return (
    <PageHeader
      eyebrow="Help"
      title="About Acadence"
      description="Faculty workload management and AI-assisted planning."
    />
  )
}
