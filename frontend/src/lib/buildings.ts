import { z } from 'zod'

export type Building = {
  id: string
  name: string
  floors: number
  rooms: number
  google_map_link: string | null
}
export type BuildingPage = {
  data: Building[]
  current_page: number
  last_page: number
  total: number
}
export const buildingSchema = z.object({
  name: z.string().trim().min(1, 'Name is required').max(32),
  floors: z.number().int().min(1).max(10),
  rooms: z.number().int().min(1).max(100),
  google_map_link: z.union([
    z.url('Enter a valid map URL').max(255),
    z.literal(''),
  ]),
})
