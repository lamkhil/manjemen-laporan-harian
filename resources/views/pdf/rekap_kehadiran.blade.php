<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekapan Harian Kehadiran Pemohon MPP - {{ $period_label }}</title>
<style>
  @page { margin: 22px 22px 34px 22px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }
  .header { border-bottom: 2px solid #0c4a6e; padding-bottom: 8px; margin-bottom: 10px; text-align: center; }
  .header h1 { margin: 0; font-size: 15px; letter-spacing: .5px; }
  .header h2 { margin: 3px 0 0 0; font-size: 12px; color: #0c4a6e; font-weight: 700; text-transform: uppercase; }
  .header h3 { margin: 2px 0 0 0; font-size: 10px; color: #6b7280; font-weight: normal; }
  table.rk { width: 100%; border-collapse: collapse; font-size: 9px; }
  table.rk th, table.rk td { border: 1px solid #cbd5e1; padding: 3px 4px; text-align: center; }
  table.rk thead th { background: #e0f2fe; color: #0c4a6e; font-weight: 700; }
  table.rk th.l, table.rk td.l { text-align: left; }
  table.rk td.no { width: 22px; color: #475569; }
  td.nm { white-space: normal; }
  tr.parent td { background: #f8fafc; font-weight: 700; }
  tr.child td.nm { padding-left: 16px; font-weight: normal; color: #334155; }
  tr.child td { color: #334155; }
  td.tot { font-weight: 700; background: #f1f5f9; }
  tr.grand td { background: #0c4a6e; color: #fff; font-weight: 700; font-size: 9.5px; }
</style>
</head>
<body>

<div class="header">
  <h1>REKAPAN HARIAN KEHADIRAN PEMOHON</h1>
  <h1>MALL PELAYANAN PUBLIK KOTA SURABAYA</h1>
  <h2>{{ $period_label }}</h2>
  <h3>Periode: {{ $range_label }}</h3>
</div>

@if(count($rows) === 0)
  <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada data kehadiran pemohon pada periode tersebut.</div>
@else
  <table class="rk">
    <thead>
      <tr>
        <th class="no">No</th>
        <th class="l" style="width:24%;">JENIS PELAYANAN</th>
        @foreach($days as $d)
          <th style="width:26px;"><span style="font-size:7px; color:#0369a1;">{{ $d['dow'] }}</span><br>{{ $d['label'] }}</th>
        @endforeach
        <th style="width:60px;">Total Per Layanan</th>
      </tr>
    </thead>
    <tbody>
      @foreach($rows as $row)
        <tr class="parent">
          <td class="no">{{ $row['no'] }}</td>
          <td class="l nm">{{ $row['name'] }}</td>
          @foreach($row['cells'] as $c)
            <td>{{ $c }}</td>
          @endforeach
          <td class="tot">{{ $row['total'] }}</td>
        </tr>
        @foreach($row['children'] as $child)
          <tr class="child">
            <td class="no"></td>
            <td class="l nm">{{ $child['name'] }}</td>
            @foreach($child['cells'] as $c)
              <td>{{ $c }}</td>
            @endforeach
            <td class="tot">{{ $child['total'] }}</td>
          </tr>
        @endforeach
      @endforeach
      <tr class="grand">
        <td></td>
        <td class="l">TOTAL KESELURUHAN</td>
        @foreach($col_totals as $c)
          <td>{{ $c }}</td>
        @endforeach
        <td>{{ $grand_total }}</td>
      </tr>
    </tbody>
  </table>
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
