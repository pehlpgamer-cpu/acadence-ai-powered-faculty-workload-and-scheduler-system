import Swal from 'sweetalert2'

const theme = {
  background: 'var(--popover)',
  color: 'var(--popover-foreground)',
}

let confirming = false
let closing: Promise<void> | undefined
let pendingToast: { title: string; icon: 'success' | 'error' } | undefined

export function notifyAction(title: string, icon: 'success' | 'error') {
  if (confirming) {
    pendingToast = { title, icon }
    return
  }
  void Swal.fire({
    ...theme,
    titleText: title,
    icon,
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: true,
    timer: icon === 'error' ? 6500 : 3500,
    timerProgressBar: true,
  })
}

export async function confirmAction(
  title: string,
  confirmButtonText: string,
  text?: string,
) {
  if (closing) await closing
  if (confirming) return false
  confirming = true
  try {
    const dialog = document.querySelector<HTMLElement>(
      '[data-slot="dialog-content"][data-open]',
    )
    // Let SweetAlert restore focus and page accessibility before the editor unmounts.
    let finishClosing!: () => void
    const closed = new Promise<void>((resolve) => {
      finishClosing = resolve
    })
    const result = await Swal.fire({
      ...theme,
      titleText: title,
      text,
      icon: 'warning',
      confirmButtonText,
      buttonsStyling: false,
      customClass: {
        confirmButton:
          'm-1 rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground focus-visible:outline-2 focus-visible:outline-offset-2',
        cancelButton:
          'm-1 rounded-md bg-secondary px-4 py-2 font-medium text-secondary-foreground focus-visible:outline-2 focus-visible:outline-offset-2',
      },
      showCancelButton: true,
      focusCancel: true,
      allowOutsideClick: false,
      keydownListenerCapture: true,
      target: dialog ?? undefined,
      topLayer: true,
      heightAuto: false,
      willClose: () => {
        closing = closed
      },
      didDestroy: finishClosing,
    })
    await closed
    return result.isConfirmed
  } finally {
    confirming = false
    closing = undefined
    if (pendingToast) {
      const toast = pendingToast
      pendingToast = undefined
      notifyAction(toast.title, toast.icon)
    }
  }
}
