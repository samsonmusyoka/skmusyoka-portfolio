import { useEffect, useRef } from 'react'
import type { ReactNode } from 'react'
import { Icon } from './Icons'

type DialogProps = {
  open: boolean
  onClose: () => void
  labelledBy: string
  children: ReactNode
}

/** Native modal dialog: focus trapping, Escape handling and focus restore come from the platform. */
export function Dialog({ open, onClose, labelledBy, children }: DialogProps) {
  const ref = useRef<HTMLDialogElement>(null)

  useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (open && !dialog.open) dialog.showModal()
    if (!open && dialog.open) dialog.close()
  }, [open])

  useEffect(() => {
    if (!open) return
    const root = document.documentElement
    const previous = root.style.overflow
    root.style.overflow = 'hidden'
    return () => {
      root.style.overflow = previous
    }
  }, [open])

  return (
    <dialog
      ref={ref}
      className="modal-dialog"
      aria-labelledby={labelledBy}
      onClose={onClose}
      onClick={(event) => {
        if (event.target === event.currentTarget) onClose()
      }}
    >
      {open ? (
        <div className="modal-inner">
          <button type="button" className="icon-button modal-close" onClick={onClose} aria-label="Close dialog">
            <Icon name="close" />
          </button>
          {children}
        </div>
      ) : null}
    </dialog>
  )
}
