<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Harian {{ $sub_bidang->name }} - {{ $tanggal }}</title>
<style>
  @page { margin: 26px 26px 36px 26px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 13px; color: #111827; margin: 0; }
  .section { margin-top: 14px; }
  .section h3 { font-size: 13px; font-weight: 700; margin: 0 0 6px 0; color: #0c4a6e; }
  .photo-collage table { width: 100%; border-collapse: collapse; }
  .title { text-align: center; font-weight: 700; font-size: 18px; letter-spacing: .5px; margin-top: 14px; }
  .tanggal { text-align: center; font-weight: 700; font-size: 13px; margin: 2px 0 12px 0; }
  .list { margin: 0 4px; }
  .li { padding: 2px 0; border-bottom: 1px dotted #e5e7eb; }
  .li .nm { display: inline; }
  .li .val { float: right; font-weight: 700; }
  .li.sub-li { padding-left: 22px; color: #475569; font-size: 12px; border-bottom: none; }
  .total { margin-top: 12px; padding-top: 8px; border-top: 2px solid #0c4a6e; font-weight: 700; font-size: 15px; color: #0c4a6e; }
  .total .val { float: right; }
  .footer-page { position: fixed; bottom: -22px; left: 0; right: 0; text-align: center; color: #2563eb; font-size: 10px; font-weight: 700; }
</style>
</head>
<body>

@if(count($collage ?? []) > 0)
<div class="photo-collage">
  <table>
    @foreach(array_chunk($collage, 4) as $row)
      <tr>
        @foreach($row as $abs)
          <td style="width:25%; padding:2px;">
            <img src="{{ $abs }}" style="width:100%; height:110px; object-fit:cover; border:1px solid #e5e7eb;">
          </td>
        @endforeach
        @for($k = count($row); $k < 4; $k++)<td style="width:25%;"></td>@endfor
      </tr>
    @endforeach
  </table>
</div>
@endif

<div class="title">{{ strtoupper($sub_bidang->name) }}</div>
<div class="tanggal">Tanggal : {{ $tanggal }}</div>

<div class="list">
  @foreach($rows as $r)
    <div class="li"><span class="nm">{{ $r['name'] }}</span><span class="val">{{ $r['total'] > 0 ? $r['total'] : '' }}</span></div>
    @foreach($r['jenis'] as $jn => $jc)
      <div class="li sub-li">{{ $jn }} = {{ $jc }}</div>
    @endforeach
  @endforeach
  @foreach($extra as $jn => $jc)
    <div class="li"><span class="nm">{{ $jn }}</span><span class="val">{{ $jc }}</span></div>
  @endforeach
</div>

<div class="total"><span>Jumlah</span><span class="val">{{ $total }}</span></div>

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
