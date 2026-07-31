import { useEffect, useState } from 'react'
import { TriangleAlert } from 'lucide-react'
import {
  AlertDialog,
  AlertDialogContent,
  AlertDialogHeader,
  AlertDialogFooter,
  AlertDialogTitle,
  AlertDialogDescription,
  AlertDialogAction,
  AlertDialogCancel,
} from '@/ui/alert-dialog'
import { cn } from '@/lib/utils'

let counter = 0
const resolvers = new Map()

/**
 * Dialog konfirmasi reusable pengganti window.confirm(), kini di atas Radix
 * AlertDialog (shadcn). API imperatif dipertahankan:
 *   if (!(await confirmDialog({ title, message }))) return
 * Opsi: title, message, confirmText, cancelText, tone ('danger'|'brand').
 */
export function confirmDialog(opts = {}) {
  const id = ++counter
  return new Promise((resolve) => {
    resolvers.set(id, resolve)
    window.dispatchEvent(new CustomEvent('app:confirm', { detail: { id, ...opts } }))
  })
}

function settle(id, value) {
  const resolve = resolvers.get(id)
  if (resolve) {
    resolvers.delete(id)
    resolve(value)
  }
}

export function ConfirmHost() {
  const [dialog, setDialog] = useState(null)

  useEffect(() => {
    function onConfirm(e) { setDialog(e.detail) }
    window.addEventListener('app:confirm', onConfirm)
    return () => window.removeEventListener('app:confirm', onConfirm)
  }, [])

  function close(value) {
    if (dialog) settle(dialog.id, value)
    setDialog(null)
  }

  const {
    title = 'Konfirmasi',
    message,
    confirmText = 'Hapus',
    cancelText = 'Batal',
    tone = 'danger',
  } = dialog || {}

  return (
    <AlertDialog open={!!dialog} onOpenChange={(o) => { if (!o) close(false) }}>
      <AlertDialogContent>
        <AlertDialogHeader>
          <div className="flex items-start gap-4">
            <span
              className={cn(
                'grid h-11 w-11 shrink-0 place-items-center rounded-full',
                tone === 'danger' ? 'bg-red-100 text-red-600' : 'bg-brand-100 text-brand-700'
              )}
            >
              <TriangleAlert className="h-6 w-6" />
            </span>
            <div className="min-w-0 flex-1 space-y-1">
              <AlertDialogTitle>{title}</AlertDialogTitle>
              {message && <AlertDialogDescription className="break-words">{message}</AlertDialogDescription>}
            </div>
          </div>
        </AlertDialogHeader>
        <AlertDialogFooter>
          <AlertDialogCancel onClick={() => close(false)}>{cancelText}</AlertDialogCancel>
          <AlertDialogAction
            onClick={() => close(true)}
            className={cn(tone === 'danger' && 'bg-destructive text-destructive-foreground hover:bg-destructive/90')}
          >
            {confirmText}
          </AlertDialogAction>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  )
}
