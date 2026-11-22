import { useDeferredValue, useEffect, useState } from 'react'
import { createFileRoute } from '@tanstack/react-router'
import { Plus } from '@phosphor-icons/react'
import { z } from 'zod'
import { Abilities, requireAuth } from '#/lib/auth'
import { buildingsQueryOptions, type Building } from '#/lib/buildings'
import { AppShell } from '#/components/AppShell'
import { Can } from '#/components/common/Can'
import { PageHeader } from '#/components/common/PageHeader'
import { BuildingList } from '#/components/buildings/BuildingList'
import { BuildingFormDialog } from '#/components/buildings/BuildingFormDialog'
import { DeleteBuildingDialog } from '#/components/buildings/DeleteBuildingDialog'
import { Button } from '#/components/ui/button'

const searchSchema = z.object({
  // default() keeps keys optional for links/redirects; catch() drops bad values.
  page: z.coerce.number().int().min(1).default(1).catch(1),
  q: z.string().default('').catch(''),
})

export const Route = createFileRoute('/buildings')({
  validateSearch: searchSchema,
  beforeLoad: ({ context }) => requireAuth(context.queryClient),
  loaderDeps: ({ search }) => search,
  // Prefetch only; errors (e.g. 403) are shown by the list, not the router.
  loader: ({ context, deps }) =>
    void context.queryClient
      .prefetchQuery(buildingsQueryOptions({ page: deps.page, search: deps.q }))
      .catch(() => undefined),
  component: BuildingsPage,
})

function BuildingsPage() {
  const { page, q } = Route.useSearch()
  const navigate = Route.useNavigate()
  const [searchInput, setSearchInput] = useState(q)
  const deferredSearch = useDeferredValue(searchInput)
  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Building | null>(null)
  const [deleting, setDeleting] = useState<Building | null>(null)

  // Keep the URL in sync with the (deferred) search box; reset to page 1.
  useEffect(() => {
    if (deferredSearch !== q) {
      void navigate({ search: { page: 1, q: deferredSearch }, replace: true })
    }
  }, [deferredSearch, q, navigate])

  const goToPage = (next: number) => void navigate({ search: (s) => ({ ...s, page: next }) })

  function openForm(building: Building | null) {
    setEditing(building)
    setFormOpen(true)
  }

  return (
    <AppShell>
      <PageHeader
        eyebrow="Campus management"
        title="Buildings"
        description="Manage the buildings and spaces on your campus."
        actions={
          <Can ability={Abilities.BUILDINGS_CREATE}>
            <Button onClick={() => openForm(null)}>
              <Plus /> Add building
            </Button>
          </Can>
        }
      />
      <BuildingList
        filters={{ page, search: q }}
        searchInput={searchInput}
        onSearchChange={setSearchInput}
        onPageChange={goToPage}
        onEdit={openForm}
        onDelete={setDeleting}
      />
      <BuildingFormDialog open={formOpen} building={editing} onOpenChange={setFormOpen} />
      <DeleteBuildingDialog
        building={deleting}
        onClose={() => setDeleting(null)}
        onDeleted={() => {
          setDeleting(null)
          goToPage(1)
        }}
      />
    </AppShell>
  )
}
