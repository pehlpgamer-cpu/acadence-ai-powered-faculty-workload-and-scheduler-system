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
      description="AI-powered faculty workload and scheduler system."
    />
  )
}
