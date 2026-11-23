import { useMutation, useQueryClient, type QueryKey } from '@tanstack/react-query'

/** A mutation that refetches every query under `keys` once it succeeds. */
export function useInvalidatingMutation<TVariables>(
  keys: readonly QueryKey[],
  mutationFn: (variables: TVariables) => Promise<unknown>,
  meta?: { successMessage: string; notifyValidation?: boolean },
) {
  const client = useQueryClient()
  return useMutation({
    mutationFn,
    meta,
    onSuccess: () =>
      Promise.all(keys.map((queryKey) => client.invalidateQueries({ queryKey }))),
  })
}
