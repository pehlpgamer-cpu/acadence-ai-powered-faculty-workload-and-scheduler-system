import { useState, type FormEvent } from 'react'
import { createFileRoute, redirect, useNavigate } from '@tanstack/react-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Buildings, Plus, SignOut } from '@phosphor-icons/react'
import { z } from 'zod'
import { api, errorMessage } from '#/lib/api'
import {
  buildingSchema,
  type Building,
  type BuildingPage,
} from '#/lib/buildings'
import { BuildingList } from '#/components/buildings/BuildingList'
import { BuildingFormDialog } from '#/components/buildings/BuildingFormDialog'
import { DeleteBuildingDialog } from '#/components/buildings/DeleteBuildingDialog'
import { Button } from '#/components/ui/button'
import { Alert, AlertDescription } from '#/components/ui/alert'

export const Route = createFileRoute('/buildings')({
  beforeLoad: () => {
    if (!sessionStorage.getItem('token')) throw redirect({ to: '/login' })
  },
  component: BuildingsPage,
})
function BuildingsPage() {
  const navigate = useNavigate()
  const client = useQueryClient()
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [editing, setEditing] = useState<Building | null>(null)
  const [open, setOpen] = useState(false)
  const [deleting, setDeleting] = useState<Building | null>(null)
  const [error, setError] = useState('')
  const query = useQuery({
    queryKey: ['buildings', search, page],
    queryFn: async () =>
      (
        await api.get<BuildingPage>('/buildings', {
          params: { page, 'filter[name]': search || undefined },
        })
      ).data,
    retry: false,
  })
  const refresh = () => client.invalidateQueries({ queryKey: ['buildings'] })
  const save = useMutation({
    mutationFn: async (values: z.infer<typeof buildingSchema>) =>
      editing
        ? api.patch(`/buildings/${editing.id}`, {
            ...values,
            google_map_link: values.google_map_link || null,
          })
        : api.post('/buildings', {
            ...values,
            google_map_link: values.google_map_link || null,
          }),
    onSuccess: () => {
      setOpen(false)
      refresh()
    },
    onError: (e) => setError(errorMessage(e)),
  })
  const remove = useMutation({
    mutationFn: (id: string) => api.delete(`/buildings/${id}`),
    onSuccess: () => {
      setDeleting(null)
      setPage(1)
      refresh()
    },
    onError: (e) => setError(errorMessage(e)),
  })
  async function logout() {
    try {
      await api.post('/auth/logout')
    } catch {
      setError('Could not sign out on the server. Please try again.')
      return
    }
    sessionStorage.removeItem('token')
    client.clear()
    navigate({ to: '/login' })
  }
  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const data = new FormData(event.currentTarget)
    const parsed = buildingSchema.safeParse({
      name: data.get('name'),
      floors: Number(data.get('floors')),
      rooms: Number(data.get('rooms')),
      google_map_link: data.get('google_map_link'),
    })
    if (!parsed.success) {
      setError(parsed.error.issues[0].message)
      return
    }
    setError('')
    save.mutate(parsed.data)
  }
  function showForm(building: Building | null) {
    setError('')
    setEditing(building)
    setOpen(true)
  }
  return (
    <div className="min-h-screen bg-muted/40">
      <header className="border-b bg-background">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
          <div className="flex items-center gap-2 text-lg font-semibold">
            <Buildings size={25} weight="duotone" /> Acadence
          </div>
          <Button variant="ghost" onClick={logout}>
            <SignOut /> Sign out
          </Button>
        </div>
      </header>
      <main className="mx-auto max-w-6xl space-y-6 px-4 py-10 sm:px-6">
        <div className="flex flex-wrap items-end justify-between gap-4">
          <div>
            <p className="mb-2 text-sm font-medium text-muted-foreground">
              CAMPUS MANAGEMENT
            </p>
            <h1 className="text-3xl font-semibold tracking-tight">Buildings</h1>
            <p className="mt-2 text-muted-foreground">
              Manage the buildings and spaces on your campus.
            </p>
          </div>
          <Button onClick={() => showForm(null)}>
            <Plus /> Add building
          </Button>
        </div>
        {error && !open && !deleting && (
          <Alert variant="destructive" role="alert">
            <AlertDescription>{error}</AlertDescription>
          </Alert>
        )}
        <BuildingList
          query={query}
          search={search}
          page={page}
          onSearchChange={(value) => {
            setSearch(value)
            setPage(1)
          }}
          onPageChange={setPage}
          onEdit={showForm}
          onDelete={(building) => {
            setError('')
            setDeleting(building)
          }}
        />
      </main>
      <BuildingFormDialog
        open={open}
        editing={editing}
        error={error}
        isPending={save.isPending}
        onOpenChange={setOpen}
        onSubmit={submit}
      />
      <DeleteBuildingDialog
        deleting={deleting}
        error={error}
        isPending={remove.isPending}
        onCancel={() => setDeleting(null)}
        onConfirm={() => deleting && remove.mutate(deleting.id)}
      />
    </div>
  )
}
