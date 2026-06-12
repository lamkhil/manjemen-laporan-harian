<!DOCTYPE html>
<html lang="id">
@php use Illuminate\Support\Facades\Storage; @endphp
<head>
<meta charset="UTF-8">
<title>Daftar Aktivitas Penanaman Modal - {{ $range_label }}</title>
<style>
  @page { margin: 22px 22px 34px 22px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }
  .header { border-bottom: 2px solid #0c4a6e; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
  .header h1 { margin: 0; font-size: 15px; letter-spacing: .5px; }
  .header h3 { margin: 3px 0 0 0; font-size: 10px; color: #6b7280; font-weight: normal; }
  table.rk { width: 100%; border-collapse: collapse; font-size: 9px; }
  table.rk th, table.rk td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; }
  table.rk thead th { background: #f1f5f9; color: #0c4a6e; font-weight: 700; text-align: center; }
  .no { text-align: center; width: 20px; }
  .photo img { width: 40px; height: 40px; object-fit: cover; border: 1px solid #cbd5e1; margin: 1px; }
  .pill { display: inline-block; padding: 1px 5px; border-radius: 8px; background: #e2e8f0; color: #334155; font-size: 8.5px; }
  .sub { color: #64748b; font-size: 8.5px; }
</style>
</head>
<body>

<div class="header">
  <h1>DAFTAR AKTIVITAS PELAYANAN &amp; PENGAWASAN PENANAMAN MODAL</h1>
  <h3>Periode: {{ $range_label }}</h3>
</div>

@if($items->isEmpty())
  <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada aktivitas pada periode tersebut.</div>
@else
  <table class="rk">
    <thead>
      <tr>
        <th class="no">No</th>
        <th style="width:62px;">Tanggal</th>
        <th style="width:38px;">Waktu</th>
        <th style="width:18%;">Kategori / Jenis Layanan</th>
        <th style="width:20%;">Pemohon / Lokasi</th>
        <th>Detail</th>
        <th style="width:100px;">Foto</th>
      </tr>
    </thead>
    <tbody>
      @foreach($items as $i => $it)
        @php $rd = $it->report?->report_date; $d = $rd ? (is_string($rd) ? substr($rd,0,10) : $rd->format('Y-m-d')) : '-'; @endphp
        <tr>
          <td class="no">{{ $i + 1 }}</td>
          <td>{{ $d }}</td>
          <td>{{ $it->time ? substr((string) $it->time, 0, 5) : '-' }}</td>
          <td>
            <span class="pill">{{ $it->category?->name }}</span>
            @if($it->jenisLayanan?->name)<div class="sub">{{ $it->jenisLayanan->name }}</div>@endif
          </td>
          <td>
            @if($it->applicant_name)<div><b>{{ $it->applicant_name }}</b>{{ $it->gender ? ' ('.$it->gender.')' : '' }}</div>@endif
            @if($it->location)<div class="sub">{{ $it->location }}</div>@endif
            @if($it->company)<div class="sub">{{ $it->company }}</div>@endif
            @if(! $it->applicant_name && ! $it->location && ! $it->company)-@endif
          </td>
          <td>
            @if($it->purpose)<div><b>Keperluan:</b> {{ $it->purpose }}</div>@endif
            @if($it->complaint)<div><b>Aduan:</b> {{ $it->complaint }}</div>@endif
            @if($it->solution)<div><b>Solusi:</b> {{ $it->solution }}</div>@endif
            @if($it->notes)<div>{{ $it->notes }}</div>@endif
            @if(! $it->purpose && ! $it->complaint && ! $it->solution && ! $it->notes)-@endif
          </td>
          <td class="photo">
            @foreach($it->photos as $p)
              @if($p->is_image && $p->path && Storage::disk('public')->exists($p->path))
                <img src="{{ Storage::disk('public')->path($p->path) }}">
              @elseif($p->is_link)
                <div class="sub">🔗 {{ $p->original_name ?: 'Lampiran' }}</div>
              @endif
            @endforeach
          </td>
        </tr>
      @endforeach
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
