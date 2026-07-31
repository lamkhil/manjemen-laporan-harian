import { useMemo, useState } from 'react'
import { Check, ChevronDown, Plus } from 'lucide-react'
import { Popover, PopoverTrigger, PopoverContent } from '@/ui/popover'
import { Command, CommandInput, CommandList, CommandEmpty, CommandGroup, CommandItem } from '@/ui/command'
import { cn } from '@/lib/utils'

/**
 * Dropdown ber-search ala Filament `native(false)`, kini di atas shadcn
 * Combobox (Popover + Command / cmdk) — dapat portal, focus-trap, dan navigasi
 * keyboard bawaan Radix/cmdk.
 *
 * API props SENGAJA dipertahankan (value, onChange, options, placeholder,
 * disabled, searchable, clearable, onCreate, createLabel, className) supaya
 * seluruh halaman yang memakai <Select> tidak perlu diubah.
 *
 * Filter dikendalikan manual (shouldFilter=false) agar perilaku persis sama
 * dengan versi lama: search hanya muncul bila opsi > 7 atau bisa membuat baru.
 */
export default function Select({
  value,
  onChange,
  options = [],
  placeholder = '— Pilih —',
  disabled = false,
  searchable = true,
  clearable = false,
  className = '',
  onCreate,
  createLabel = 'Tambah',
}) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [creating, setCreating] = useState(false)

  const canCreate = typeof onCreate === 'function'
  const selected = options.find((o) => String(o.value) === String(value))
  const useSearch = (searchable && options.length > 7) || canCreate

  const filtered = useMemo(() => {
    if (!useSearch || !query) return options
    const q = query.toLowerCase()
    return options.filter((o) => String(o.label).toLowerCase().includes(q))
  }, [options, query, useSearch])

  const trimmedQuery = query.trim()
  const exactExists = options.some((o) => String(o.label).toLowerCase() === trimmedQuery.toLowerCase())
  const showCreate = canCreate && trimmedQuery && !exactExists

  function close() { setOpen(false); setQuery('') }
  function pick(v) { onChange?.(v); close() }

  async function doCreate() {
    if (!showCreate || creating) return
    setCreating(true)
    try { await onCreate(trimmedQuery) } finally { setCreating(false); close() }
  }

  return (
    <Popover open={open} onOpenChange={(o) => { if (disabled) return; setOpen(o); if (!o) setQuery('') }}>
      <PopoverTrigger asChild>
        <button
          type="button"
          disabled={disabled}
          className={cn(
            'input flex items-center justify-between gap-2 text-left',
            disabled ? 'cursor-not-allowed bg-slate-50 opacity-60' : 'cursor-pointer',
            open && 'border-brand-500 ring-2 ring-brand-100',
            className
          )}
        >
          <span className={cn('truncate', selected ? 'text-slate-800' : 'text-slate-400')}>
            {selected ? selected.label : placeholder}
          </span>
          <ChevronDown className={cn('h-4 w-4 shrink-0 text-slate-400 transition-transform', open && 'rotate-180')} />
        </button>
      </PopoverTrigger>
      <PopoverContent
        align="start"
        className="w-[--radix-popover-trigger-width] p-0"
        onOpenAutoFocus={(e) => { if (!useSearch) e.preventDefault() }}
      >
        <Command shouldFilter={false}>
          {useSearch && (
            <CommandInput
              value={query}
              onValueChange={setQuery}
              placeholder={canCreate ? 'Cari atau ketik nama baru…' : 'Cari…'}
            />
          )}
          <CommandList>
            {filtered.length === 0 && !showCreate && <CommandEmpty>Tidak ada hasil.</CommandEmpty>}
            <CommandGroup>
              {clearable && (
                <CommandItem value="__clear__" onSelect={() => pick('')} className="text-slate-400">
                  {placeholder}
                </CommandItem>
              )}
              {showCreate && (
                <CommandItem value="__create__" onSelect={doCreate} disabled={creating} className="font-medium text-brand-700">
                  <Plus className="h-4 w-4" />
                  <span className="break-words">{creating ? 'Menambah…' : <>{createLabel} “{trimmedQuery}”</>}</span>
                </CommandItem>
              )}
              {filtered.map((o) => {
                const isSel = String(o.value) === String(value)
                return (
                  <CommandItem key={String(o.value)} value={String(o.value)} onSelect={() => pick(o.value)}>
                    <span className="break-words">{o.label}</span>
                    {isSel && <Check className="ml-auto h-4 w-4 text-brand-600" />}
                  </CommandItem>
                )
              })}
            </CommandGroup>
          </CommandList>
        </Command>
      </PopoverContent>
    </Popover>
  )
}
