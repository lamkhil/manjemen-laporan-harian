import { clsx } from 'clsx'
import { twMerge } from 'tailwind-merge'

/**
 * Gabung className kondisional (clsx) lalu selesaikan konflik utility Tailwind
 * (tailwind-merge). Dipakai semua komponen UI shadcn di resources/js/ui.
 */
export function cn(...inputs) {
  return twMerge(clsx(inputs))
}
