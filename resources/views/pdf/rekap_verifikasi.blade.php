<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Proses Verifikasi Teknis - {{ $period_label }}</title>
<style>
  @page { margin: 26px 26px 36px 26px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }
  .header { border-bottom: 1px solid #e5e7eb; padding-bottom: 10px; margin-bottom: 14px; text-align: center; }
  .header h1 { margin: 0; font-size: 18px; letter-spacing: 1px; }
  .header h2 { margin: 4px 0 0 0; font-size: 13px; color: #374151; font-weight: normal; }
  .vt-block { margin-top: 14px; page-break-inside: avoid; }
  .vt-cap { font-weight: 700; font-size: 12px; color: #0c4a6e; background: #e0f2fe; padding: 4px 8px; border-radius: 3px; margin-bottom: 4px; }
  .vt-cap.total { color: #fff; background: #0c4a6e; }
  table.vt { width: 100%; border-collapse: collapse; font-size: 10.5px; }
  table.vt th { background: #f1f5f9; padding: 5px 6px; border: 1px solid #e2e8f0; text-align: center; }
  table.vt th.l, table.vt td.l { text-align: left; }
  table.vt td { padding: 5px 6px; border: 1px solid #e2e8f0; text-align: center; }
  table.vt tr.tot td { background: #f8fafc; font-weight: 700; }
  .footer-page { position: fixed; bottom: -22px; left: 0; right: 0; text-align: center; color: #2563eb; font-size: 10px; font-weight: 700; }
</style>
</head>
<body>

<div class="header">
  <h1>REKAP PROSES VERIFIKASI TEKNIS (PERIZINAN)</h1>
  <h2>Tanggal : {{ $period_label }}</h2>
</div>

@if($days->isEmpty())
  <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada data perizinan pada periode tersebut.</div>
@else
  {{-- Rincian per hari --}}
  @foreach($days as $day)
    @include('pdf._funnel_vt', ['caption' => $day['label'], 'rows' => $day['rows'], 'is_total' => false, 'cols' => $cols])
  @endforeach

  {{-- Total seluruh rentang: hanya bila lebih dari satu hari (kalau satu hari, tabel total = duplikat). --}}
  @if($days->count() > 1)
    @include('pdf._funnel_vt', ['caption' => $total_label, 'rows' => $total_rows, 'is_total' => true, 'cols' => $cols])
  @endif
@endif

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
