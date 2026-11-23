import { useState } from 'react'

/** Open/close state for a list page's create-edit dialog. */
export function useCrudDialogs<T>() {
  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<T | null>(null)

  return {
    formOpen,
    setFormOpen,
    editing,
    /** null = create, item = edit */
    openForm: (item: T | null) => {
      setEditing(item)
      setFormOpen(true)
    },
  }
}
