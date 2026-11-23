import { useMutation, useQueryClient } from '@tanstack/react-query'
import {
  buildingApi,
  buildingKeys,
  type BuildingInput,
} from '#/lib/buildings'

function useInvalidateBuildings() {
  const client = useQueryClient()
  return () => client.invalidateQueries({ queryKey: buildingKeys.all })
}

export function useSaveBuilding(id: string | null) {
  const invalidate = useInvalidateBuildings()
  return useMutation({
    meta: { successMessage: 'Building saved' },
    mutationFn: (input: BuildingInput) =>
      id ? buildingApi.update(id, input) : buildingApi.create(input),
    onSuccess: invalidate,
  })
}

export function useDeleteBuilding() {
  const invalidate = useInvalidateBuildings()
  return useMutation({
    meta: { successMessage: 'Building deleted', notifyValidation: true },
    mutationFn: (id: string) => buildingApi.remove(id),
    onSuccess: invalidate,
  })
}
