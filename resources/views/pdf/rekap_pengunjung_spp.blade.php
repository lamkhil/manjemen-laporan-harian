<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Jumlah Pengunjung SPP - {{ $period_label }}</title>
<style>
  @page { margin: 22px 22px 34px 22px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }
  .header { border-bottom: 2px solid #0c4a6e; padding-bottom: 8px; margin-bottom: 10px; text-align: center; }
  .header h1 { margin: 0; font-size: 15px; letter-spacing: .5px; }
  .header h3 { margin: 3px 0 0 0; font-size: 10px; color: #6b7280; font-weight: normal; }
  .loc-block { margin-top: 14px; page-break-inside: avoid; }
  .loc-cap { font-weight: 700; font-size: 12px; color: #0c4a6e; background: #e0f2fe; padding: 4px 8px; border-radius: 3px; margin-bottom: 4px; }
  table.rk { width: 100%; border-collapse: collapse; font-size: 9.5px; }
  table.rk th, table.rk td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: center; }
  table.rk thead th { background: #f1f5f9; color: #0c4a6e; font-weight: 700; }
  table.rk th.l, table.rk td.l { text-align: left; }
  table.rk td.no { width: 22px; color: #475569; }
  tr.tot td { background: #f8fafc; font-weight: 700; }
</style>
</head>
<body>

<div class="header">
  <h1>DAFTAR JUMLAH PENGUNJUNG SPP</h1>
  <h3>Periode: {{ $range_label }}</h3>
</div>

@php $multiDay = count($days) > 1; @endphp
@if(count($locations) === 0)
  <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada data pengunjung SPP pada periode tersebut.</div>
@else
  @foreach($locations as $loc)
    <div class="loc-block">
      @if(!empty($loc['collage_img']))
        <div class="loc-cap">Dokumentasi Pelayanan {{ $loc['name'] }}</div>
        <img src="{{ $loc['collage_img'] }}" style="width:100%; max-width:620px; display:block; margin:2px 0 8px;">
      @endif
      <div class="loc-cap">Daftar Jumlah Pengunjung {{ $loc['name'] }}</div>
      <table class="rk">
        <thead>
          <tr>
            <th class="no">No</th>
            <th class="l" style="width:22%;">Jenis Pelayanan</th>
            @foreach($days as $d)
              <th>{{ $d['label'] }}</th>
            @endforeach
            @if($multiDay)<th style="width:55px;">Total</th>@endif
          </tr>
        </thead>
        <tbody>
          @foreach($loc['rows'] as $row)
            <tr>
              <td class="no">{{ $row['no'] }}</td>
              <td class="l">{{ $row['name'] }}</td>
              @foreach($row['cells'] as $c)
                <td>{{ $c }}</td>
              @endforeach
              @if($multiDay)<td class="tot">{{ $row['total'] }}</td>@endif
            </tr>
          @endforeach
          <tr class="tot">
            <td></td>
            <td class="l">Total Pengunjung</td>
            @foreach($loc['col_totals'] as $c)
              <td>{{ $c }}</td>
            @endforeach
            @if($multiDay)<td>{{ $loc['total'] }}</td>@endif
          </tr>
        </tbody>
      </table>
    </div>
  @endforeach
@endif

<script type="text/php">
if (isset($pdf)) {
  $font = $fontMetrics->getFont("DejaVu Sans", "bold");
  $size = 8;
  $w = $pdf->get_width();
  $h = $pdf->get_height();
  $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
  $tw = $fontMetrics->getTextWidth("Halaman 99 dari 99", $font, $size);
  $x = ($w - $tw) / 2;
  $y = $h - 20;
  $pdf->page_text($x, $y, $text, $font, $size, [0.15, 0.39, 0.92]);
}
</script>

</body>
</html>
