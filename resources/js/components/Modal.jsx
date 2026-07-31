import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
} from '@/ui/dialog'
import { cn } from '@/lib/utils'

const SIZES = {
  sm: 'max-w-md',
  md: 'max-w-lg',
  lg: 'max-w-2xl',
  xl: 'max-w-4xl',
}

/**
 * Dialog pop-up reusable — kini di atas Radix Dialog (shadcn) supaya dapat
 * focus-trap, kunci scroll, Escape, dan aksesibilitas yang benar. API props
 * SENGAJA dipertahankan (open, onClose, title, description, children, footer,
 * size) agar seluruh halaman yang memakai <Modal> tidak perlu diubah.
 */
export default function Modal({ open, onClose, title, description, children, footer, size = 'lg' }) {
  return (
    <Dialog open={open} onOpenChange={(o) => { if (!o) onClose?.() }}>
      <DialogContent
        className={cn(
          'flex max-h-[calc(100vh-2rem)] flex-col gap-0 p-0',
          SIZES[size] || SIZES.lg
        )}
      >
        <DialogHeader className="shrink-0 space-y-0.5 border-b border-slate-100 px-5 py-4 text-left">
          <DialogTitle className={cn('font-bold text-slate-800', !title && 'sr-only')}>
            {title || 'Dialog'}
          </DialogTitle>
          {description
            ? <DialogDescription className="text-xs text-slate-500">{description}</DialogDescription>
            : <DialogDescription className="sr-only">Dialog</DialogDescription>}
        </DialogHeader>

        <div className="overflow-y-auto px-5 py-4">{children}</div>

        {footer && (
          <div className="flex shrink-0 justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3">
            {footer}
          </div>
        )}
      </DialogContent>
    </Dialog>
  )
}
