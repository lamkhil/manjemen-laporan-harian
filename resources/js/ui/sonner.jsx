import { Toaster as Sonner, toast } from 'sonner'

/**
 * Toaster global (HUT RI: sukses hijau, error merah destructive). Dipasang
 * sekali di root. Ganti pemakaian lib/toast lama secara bertahap dengan
 * `import { toast } from '@/ui/sonner'`.
 */
function Toaster(props) {
  return (
    <Sonner
      position="top-right"
      toastOptions={{
        classNames: {
          toast: 'group toast group-[.toaster]:bg-background group-[.toaster]:text-foreground group-[.toaster]:border-border group-[.toaster]:shadow-lg group-[.toaster]:rounded-lg',
          description: 'group-[.toast]:text-muted-foreground',
          actionButton: 'group-[.toast]:bg-primary group-[.toast]:text-primary-foreground',
          cancelButton: 'group-[.toast]:bg-muted group-[.toast]:text-muted-foreground',
          success: 'group-[.toaster]:!text-emerald-700',
          error: 'group-[.toaster]:!text-destructive',
        },
      }}
      {...props}
    />
  )
}

export { Toaster, toast }
