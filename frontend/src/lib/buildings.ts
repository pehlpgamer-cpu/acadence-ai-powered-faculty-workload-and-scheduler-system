import { keepPreviousData, queryOptions } from '@tanstack/react-query'
import { z } from 'zod'
import { api } from '#/lib/api'

export type Building = {
  id: string
  name: string
  floors: number
  rooms: number
  google_map_link: string | null
}

/** Laravel LengthAwarePaginator JSON (BuildingController@index). */
export type BuildingPage = {
  data: Building[]
  current_page: number
  last_page: number
  total: number
}

// Mirrors Store/UpdateBuildingRequest rules.
export const buildingSchema = z.object({
  name: z.string().trim().min(1, 'Name is required').max(32, 'Max 32 characters'),
  floors: z.number('Floors must be a number').int().min(1, 'Min 1').max(10, 'Max 10'),
  rooms: z.number('Rooms must be a number').int().min(1, 'Min 1').max(100, 'Max 100'),
  google_map_link: z
    .union([z.url('Enter a valid map URL').max(255), z.literal('')])
    .transform((v) => v || null),
})
export type BuildingInput = z.output<typeof buildingSchema>

export function parseBuildingForm(form: FormData) {
  const num = (key: string) => {
    const raw = String(form.get(key) ?? '').trim()
    return raw === '' ? Number.NaN : Number(raw)
  }
  return buildingSchema.safeParse({
    name: form.get('name') ?? '',
    floors: num('floors'),
    rooms: num('rooms'),
    google_map_link: String(form.get('google_map_link') ?? '').trim(),
  })
}

export type BuildingFilters = { page: number; search: string }

export const buildingKeys = {
  all: ['buildings'] as const,
  list: (f: BuildingFilters) => [...buildingKeys.all, 'list', f] as const,
}

export const buildingsQueryOptions = (filters: BuildingFilters) =>
  queryOptions({
    queryKey: buildingKeys.list(filters),
    queryFn: async ({ signal }) =>
      (
        await api.get<BuildingPage>('/buildings', {
          signal,
          params: {
            page: filters.page,
            'filter[name]': filters.search || undefined,
          },
        })
      ).data,
    placeholderData: keepPreviousData,
  })

export const buildingApi = {
  create: (input: BuildingInput) => api.post('/buildings', input),
  update: (id: string, input: BuildingInput) =>
    api.patch(`/buildings/${id}`, input),
  remove: (id: string) => api.delete(`/buildings/${id}`),
}
