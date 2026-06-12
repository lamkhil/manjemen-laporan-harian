<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kinerja DPMPTSP {{ $period_label }}</title>
<style>
  @page { margin: 26px 26px 36px 26px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }
  .header { border-bottom: 1px solid #e5e7eb; padding-bottom: 10px; margin-bottom: 8px; text-align: center; }
  .header h1 { margin: 0; font-size: 18px; letter-spacing: 1px; }
  .header h2 { margin: 4px 0 0 0; font-size: 13px; color: #374151; font-weight: normal; }
  .unit-title { background: #0c4a6e; color: #fff; padding: 7px 10px; font-weight: 700; font-size: 14px; border-radius: 4px; margin-top: 18px; letter-spacing: .5px; }
  .sub-block { border: 1px solid #e5e7eb; border-radius: 4px; padding: 8px 12px; margin-top: 10px; }
  .sub-block.unit { border: 1px solid #bae6fd; background: #f0f9ff; }
  .sub-title { font-weight: 700; font-size: 13px; color: #0c4a6e; }
  .sub-date { color: #6b7280; font-size: 10.5px; margin-bottom: 4px; }
  .section { margin-top: 8px; }
  .section h3 { font-size: 12px; font-weight: 700; margin: 0 0 4px 0; color: #334155; }
  .kv-row { display: table; width: 100%; padding: 2px 0; font-size: 11px; }
  .kv-key { display: table-cell; }
  .kv-val { display: table-cell; text-align: right; font-weight: 700; width: 80px; }
  .total-row { border-top: 2px solid #0c4a6e; margin-top: 4px; padding-top: 4px; font-size: 12px; }
  .total-row .kv-key { color: #0c4a6e; font-weight: 700; }
  .total-row .kv-val { color: #0c4a6e; }
  .footer-page { position: fixed; bottom: -22px; left: 0; right: 0; text-align: center; color: #2563eb; font-size: 10px; font-weight: 700; }
</style>
</head>
<body>

<div class="header">
  <h1>KINERJA DPMPTSP</h1>
  <h2>{{ $period_label }}</h2>
</div>

@forelse($units as $unit)
  <div class="unit-title">{{ strtoupper($unit['name']) }}</div>

  {{-- Blok Layanan Unit: milik unit sendiri (perizinan / verifikasi berkas), independen dari sub --}}
  @if(count($unit['jenis']) > 0 || count($unit['perizinan']) > 0)
    <div class="sub-block unit">
      <div class="sub-title">🏛 {{ $unit['name'] }} — Layanan Unit</div>
      <div class="sub-date">Tanggal : {{ $period_label }}</div>

      @if(count($unit['jenis']) > 0)
        <div class="section">
          <h3>Rekap Jenis Layanan / Keperluan</h3>
          @foreach($unit['jenis'] as $j)
            <div class="kv-row">
              <div class="kv-key">{{ $j['name'] }}</div>
              <div class="kv-val">{{ $j['count'] }}</div>
            </div>
          @endforeach
          <div class="kv-row total-row">
            <div class="kv-key">Total</div>
            <div class="kv-val">{{ $unit['jenis_total'] }}</div>
          </div>
        </div>
      @endif

      @if(count($unit['perizinan']) > 0)
        @include('pdf._funnel', ['rows' => $unit['perizinan'], 'with_notes' => true])
      @endif
    </div>
  @endif

  {{-- Sub unit: rekap per loket (semua loket aktif, incl 0) --}}
  @foreach($unit['subs'] as $sub)
    <div class="sub-block">
      <div class="sub-title">{{ $sub['name'] }}</div>
      <div class="sub-date">Tanggal : {{ $period_label }}</div>
      @if(count($sub['lokets']) > 0)
      <div class="section">
        <h3>Rekap Per Loket</h3>
        @foreach($sub['lokets'] as $lk)
          <div class="kv-row">
            <div class="kv-key">{{ $lk['name'] }}</div>
            <div class="kv-val">{{ $lk['count'] }}</div>
          </div>
        @endforeach
        <div class="kv-row total-row">
          <div class="kv-key">Jumlah Keseluruhan</div>
          <div class="kv-val">{{ $sub['loket_total'] }}</div>
        </div>
      </div>
      @endif
    </div>
  @endforeach
@empty
  <div class="muted" style="text-align:center; margin-top: 40px;">Tidak ada unit untuk ditampilkan.</div>
@endforelse

<script type="text/php">
if (isset($pdf)) {
  $font = $fontMetrics->getFont("DejaVu Sans", "bold");
  $size = 9;
  $w = $pdf->get_width();
  $h = $pdf->get_height();
  $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
  $tw = $fontMetrics->getTextWidth("Halaman 99 dari 99", $font, $size);
  $x = ($w - $tw) / 2;
  $y = $h - 24;
  $pdf->page_text($x, $y, $text, $font, $size, [0.15, 0.39, 0.92]);
}
</script>

</body>
</html>
