import { useDeferredValue, useEffect, useState } from 'react'

/**
 * Local search box state that commits to the URL once typing settles.
 * `value` is the current URL value; `commit` writes a new one.
 */
export function useSearchInput(value: string, commit: (next: string) => void) {
  const [input, setInput] = useState(value)
  const deferred = useDeferredValue(input)

  useEffect(() => {
    if (deferred !== value) commit(deferred)
  }, [deferred, value, commit])

  return [input, setInput] as const
}
