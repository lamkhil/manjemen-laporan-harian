import { useMemo, useState } from 'react'
import { Check, ChevronDown } from 'lucide-react'
import { Popover, PopoverTrigger, PopoverContent } from '@/ui/popover'
import { Command, CommandInput, CommandList, CommandEmpty, CommandGroup, CommandItem } from '@/ui/command'
import { cn } from '@/lib/utils'

/**
 * Dropdown multi-pilih ber-search, kini di atas shadcn Combobox (Popover +
 * Command). Mengembalikan array nilai. API props dipertahankan (values,
 * onChange, options, placeholder, disabled, className) — plus fitur lama:
 * "Pilih semua/Kosongkan" (atas hasil filter) dan "Reset".
 */
export default function MultiSelect({
  values = [],
  onChange,
  options = [],
  placeholder = 'Semua',
  disabled = false,
  className = '',
}) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')

  const useSearch = options.length > 7
  const selectedSet = useMemo(() => new Set(values.map(String)), [values])

  const filtered = useMemo(() => {
    if (!useSearch || !query) return options
    const q = query.toLowerCase()
    return options.filter((o) => String(o.label).toLowerCase().includes(q))
  }, [options, query, useSearch])

  const label = values.length === 0
    ? placeholder
    : values.length === 1
      ? (options.find((o) => String(o.value) === String(values[0]))?.label || `${values.length} dipilih`)
      : `${values.length} dipilih`

  function toggle(val) {
    const exists = selectedSet.has(String(val))
    onChange?.(exists ? values.filter((v) => String(v) !== String(val)) : [...values, val])
  }

  const allFilteredChecked = filtered.length > 0 && filtered.every((o) => selectedSet.has(String(o.value)))

  function toggleAllFiltered() {
    const ids = filtered.map((o) => o.value)
    if (allFilteredChecked) {
      onChange?.(values.filter((v) => !ids.some((id) => String(id) === String(v))))
    } else {
      onChange?.([...new Set([...values, ...ids].map(String))].map((s) => {
        const opt = options.find((o) => String(o.value) === s)
        return opt ? opt.value : s
      }))
    }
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
          <span className={cn('truncate', values.length ? 'text-slate-800' : 'text-slate-400')}>{label}</span>
          <ChevronDown className={cn('h-4 w-4 shrink-0 text-slate-400 transition-transform', open && 'rotate-180')} />
        </button>
      </PopoverTrigger>
      <PopoverContent
        align="start"
        className="w-[--radix-popover-trigger-width] min-w-[220px] p-0"
        onOpenAutoFocus={(e) => { if (!useSearch) e.preventDefault() }}
      >
        <Command shouldFilter={false}>
          {useSearch && (
            <CommandInput value={query} onValueChange={setQuery} placeholder="Cari…" />
          )}
          <div className="flex items-center justify-between border-b border-slate-100 px-3 py-1.5 text-xs">
            <button type="button" className="text-brand-600 hover:underline" onClick={toggleAllFiltered}>
              {allFilteredChecked ? 'Kosongkan' : 'Pilih semua'}
            </button>
            {values.length > 0 && (
              <button type="button" className="text-slate-400 hover:underline" onClick={() => onChange?.([])}>Reset</button>
            )}
          </div>
          <CommandList>
            {filtered.length === 0 && <CommandEmpty>Tidak ada hasil.</CommandEmpty>}
            <CommandGroup>
              {filtered.map((o) => {
                const isSel = selectedSet.has(String(o.value))
                return (
                  <CommandItem
                    key={String(o.value)}
                    value={String(o.value)}
                    onSelect={() => toggle(o.value)}
                    className={cn(isSel && 'text-brand-700')}
                  >
                    <span
                      className={cn(
                        'flex h-4 w-4 items-center justify-center rounded border',
                        isSel ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-300'
                      )}
                    >
                      {isSel && <Check className="h-3 w-3" />}
                    </span>
                    <span className="break-words">{o.label}</span>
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
