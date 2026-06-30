<!DOCTYPE html>
<html lang="id">
@php use Illuminate\Support\Facades\Storage; @endphp
<head>
<meta charset="UTF-8">
<title>Rekap Semua - {{ $range_label }}</title>
<style>
  @page { margin: 22px 22px 34px 22px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }

  /* Tiap kategori mulai di halaman baru (kecuali yang pertama). */
  .cat { page-break-before: always; }
  .cat.first { page-break-before: avoid; }

  .header { border-bottom: 2px solid #0c4a6e; padding-bottom: 8px; margin-bottom: 12px; text-align: center; }
  .header h1 { margin: 0; font-size: 15px; letter-spacing: .5px; }
  .header h2 { margin: 3px 0 0 0; font-size: 12px; color: #0c4a6e; font-weight: 700; text-transform: uppercase; }
  .header h3 { margin: 3px 0 0 0; font-size: 10px; color: #6b7280; font-weight: normal; }

  /* ---- Pengunjung SPP ---- */
  .c-spp table.rk { width: 100%; border-collapse: collapse; font-size: 9.5px; }
  .c-spp table.rk th, .c-spp table.rk td { border: 1px solid #cbd5e1; padding: 3px 5px; text-align: center; }
  .c-spp table.rk thead th { background: #f1f5f9; color: #0c4a6e; font-weight: 700; }
  .c-spp table.rk th.l, .c-spp table.rk td.l { text-align: left; }
  .c-spp table.rk td.no { width: 22px; color: #475569; }
  .c-spp .loc-block { margin-top: 14px; page-break-inside: avoid; }
  .c-spp .loc-cap { font-weight: 700; font-size: 12px; color: #0c4a6e; background: #e0f2fe; padding: 4px 8px; border-radius: 3px; margin-bottom: 4px; }
  .c-spp tr.tot td { background: #f8fafc; font-weight: 700; }

  /* ---- Kehadiran Pemohon MPP (Pengunjung MPP) ---- */
  .c-keh table.rk { width: 100%; border-collapse: collapse; font-size: 9px; }
  .c-keh table.rk th, .c-keh table.rk td { border: 1px solid #cbd5e1; padding: 3px 4px; text-align: center; }
  .c-keh table.rk thead th { background: #e0f2fe; color: #0c4a6e; font-weight: 700; }
  .c-keh table.rk th.l, .c-keh table.rk td.l { text-align: left; }
  .c-keh table.rk td.no { width: 22px; color: #475569; }
  .c-keh td.nm { white-space: normal; }
  .c-keh tr.parent td { background: #f8fafc; font-weight: 700; }
  .c-keh tr.child td.nm { padding-left: 16px; font-weight: normal; color: #334155; }
  .c-keh tr.child td { color: #334155; }
  .c-keh td.tot { font-weight: 700; background: #f1f5f9; }
  .c-keh tr.grand td { background: #0c4a6e; color: #fff; font-weight: 700; font-size: 9.5px; }

  /* ---- Pengunjung Klinik Investasi & Online MPP (struktur sama) ---- */
  .c-daily table.rk { width: 100%; border-collapse: collapse; font-size: 9.5px; }
  .c-daily table.rk th, .c-daily table.rk td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: center; }
  .c-daily table.rk thead th { background: #f1f5f9; color: #0c4a6e; font-weight: 700; }
  .c-daily table.rk thead th.dow { background: #e0f2fe; font-size: 8.5px; }
  .c-daily table.rk th.l, .c-daily table.rk td.l { text-align: left; }
  .c-daily table.rk td.no { width: 22px; color: #475569; }
  .c-daily td.tot { font-weight: 700; background: #f1f5f9; }
  .c-daily tr.grand td { background: #f8fafc; font-weight: 700; }

  /* ---- Verifikasi Teknis ---- */
  .c-vt .vt-block { margin-top: 14px; page-break-inside: avoid; }
  .c-vt .vt-cap { font-weight: 700; font-size: 12px; color: #0c4a6e; background: #e0f2fe; padding: 4px 8px; border-radius: 3px; margin-bottom: 4px; }
  .c-vt .vt-cap.total { color: #fff; background: #0c4a6e; }
  .c-vt table.vt { width: 100%; border-collapse: collapse; font-size: 10.5px; }
  .c-vt table.vt th { background: #f1f5f9; padding: 5px 6px; border: 1px solid #e2e8f0; text-align: center; }
  .c-vt table.vt th.l, .c-vt table.vt td.l { text-align: left; }
  .c-vt table.vt td { padding: 5px 6px; border: 1px solid #e2e8f0; text-align: center; }
  .c-vt table.vt tr.tot td { background: #f8fafc; font-weight: 700; }

  /* ---- Penanaman Modal (list aktivitas) ---- */
  .c-pm table.rk { width: 100%; border-collapse: collapse; font-size: 9px; }
  .c-pm table.rk th, .c-pm table.rk td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; }
  .c-pm table.rk thead th { background: #f1f5f9; color: #0c4a6e; font-weight: 700; text-align: center; }
  .c-pm .no { text-align: center; width: 20px; }
  .c-pm .photo img { width: 40px; height: 40px; object-fit: cover; border: 1px solid #cbd5e1; margin: 1px; }
  .c-pm .pill { display: inline-block; padding: 1px 5px; border-radius: 8px; background: #e2e8f0; color: #334155; font-size: 8.5px; }
  .c-pm .sub { color: #64748b; font-size: 8.5px; }
</style>
</head>
<body>

{{-- ════════ 1. PENGUNJUNG SPP ════════ --}}
@php $p = $spp; $multiDay = count($p['days']) > 1; @endphp
<section class="cat first c-spp">
  <div class="header">
    <h1>DAFTAR JUMLAH PENGUNJUNG SPP</h1>
    <h3>Periode: {{ $p['range_label'] }}</h3>
  </div>
  @if(count($p['locations']) === 0)
    <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada data pengunjung SPP pada periode tersebut.</div>
  @else
    @foreach($p['locations'] as $loc)
      <div class="loc-block">
        <div class="loc-cap">Daftar Jumlah Pengunjung {{ $loc['name'] }}</div>
        <table class="rk">
          <thead>
            <tr>
              <th class="no">No</th>
              <th class="l" style="width:22%;">Jenis Pelayanan</th>
              @foreach($p['days'] as $d)<th>{{ $d['label'] }}</th>@endforeach
              @if($multiDay)<th style="width:55px;">Total</th>@endif
            </tr>
          </thead>
          <tbody>
            @foreach($loc['rows'] as $row)
              <tr>
                <td class="no">{{ $row['no'] }}</td>
                <td class="l">{{ $row['name'] }}</td>
                @foreach($row['cells'] as $c)<td>{{ $c }}</td>@endforeach
                @if($multiDay)<td class="tot">{{ $row['total'] }}</td>@endif
              </tr>
            @endforeach
            <tr class="tot">
              <td></td>
              <td class="l">Total Pengunjung</td>
              @foreach($loc['col_totals'] as $c)<td>{{ $c }}</td>@endforeach
              @if($multiDay)<td>{{ $loc['total'] }}</td>@endif
            </tr>
          </tbody>
        </table>
      </div>
    @endforeach
  @endif
</section>

{{-- ════════ 2. PENGUNJUNG MPP (KEHADIRAN PEMOHON) ════════ --}}
@php $p = $kehadiran; @endphp
<section class="cat c-keh">
  <div class="header">
    <h1>REKAPAN HARIAN KEHADIRAN PEMOHON</h1>
    <h1>MALL PELAYANAN PUBLIK KOTA SURABAYA</h1>
    <h2>{{ $p['period_label'] }}</h2>
    <h3>Periode: {{ $p['range_label'] }}</h3>
  </div>
  @if(count($p['rows']) === 0)
    <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada data kehadiran pemohon pada periode tersebut.</div>
  @else
    <table class="rk">
      <thead>
        <tr>
          <th class="no">No</th>
          <th class="l" style="width:24%;">JENIS PELAYANAN</th>
          @foreach($p['days'] as $d)
            <th style="width:26px;"><span style="font-size:7px; color:#0369a1;">{{ $d['dow'] }}</span><br>{{ $d['label'] }}</th>
          @endforeach
          <th style="width:60px;">Total Per Layanan</th>
        </tr>
      </thead>
      <tbody>
        @foreach($p['rows'] as $row)
          <tr class="parent">
            <td class="no">{{ $row['no'] }}</td>
            <td class="l nm">{{ $row['name'] }}</td>
            @foreach($row['cells'] as $c)<td>{{ $c }}</td>@endforeach
            <td class="tot">{{ $row['total'] }}</td>
          </tr>
          @foreach($row['children'] as $child)
            <tr class="child">
              <td class="no"></td>
              <td class="l nm">{{ $child['name'] }}</td>
              @foreach($child['cells'] as $c)<td>{{ $c }}</td>@endforeach
              <td class="tot">{{ $child['total'] }}</td>
            </tr>
          @endforeach
        @endforeach
        <tr class="grand">
          <td></td>
          <td class="l">TOTAL KESELURUHAN</td>
          @foreach($p['col_totals'] as $c)<td>{{ $c }}</td>@endforeach
          <td>{{ $p['grand_total'] }}</td>
        </tr>
      </tbody>
    </table>
  @endif
</section>

{{-- ════════ 3. PENGUNJUNG KLINIK INVESTASI ════════ --}}
@php $p = $klinik; $multiDay = count($p['days']) > 1; @endphp
<section class="cat c-daily">
  <div class="header">
    <h1>DAFTAR JUMLAH PENGUNJUNG KLINIK INVESTASI</h1>
    <h3>Periode: {{ $p['range_label'] }}</h3>
  </div>
  @include('pdf._daily_table', ['p' => $p, 'multiDay' => $multiDay, 'empty' => 'Tidak ada data pengunjung Klinik Investasi pada periode tersebut.'])
</section>

{{-- ════════ 4. PENGUNJUNG ONLINE MPP ════════ --}}
@php $p = $online; $multiDay = count($p['days']) > 1; @endphp
<section class="cat c-daily">
  <div class="header">
    <h1>DAFTAR JUMLAH PENGUNJUNG ONLINE MPP</h1>
    <h3>Periode: {{ $p['range_label'] }}</h3>
  </div>
  @include('pdf._daily_table', ['p' => $p, 'multiDay' => $multiDay, 'empty' => 'Tidak ada data pengunjung online pada periode tersebut.'])
</section>

{{-- ════════ 5. VERIFIKASI TEKNIS ════════ --}}
@php $p = $verifikasi; @endphp
<section class="cat c-vt">
  <div class="header">
    <h1>REKAP PROSES VERIFIKASI TEKNIS (PERIZINAN)</h1>
    <h2 style="text-transform:none; color:#374151; font-weight:normal;">Tanggal : {{ $p['period_label'] }}</h2>
  </div>
  @if($p['days']->isEmpty())
    <div class="muted" style="text-align:center; padding: 40px 0;">Tidak ada data perizinan pada periode tersebut.</div>
  @else
    @foreach($p['days'] as $day)
      @include('pdf._funnel_vt', ['caption' => $day['label'], 'rows' => $day['rows'], 'is_total' => false, 'cols' => $p['cols']])
    @endforeach
    @if($p['days']->count() > 1)
      @include('pdf._funnel_vt', ['caption' => $p['total_label'], 'rows' => $p['total_rows'], 'is_total' => true, 'cols' => $p['cols']])
    @endif
  @endif
</section>

{{-- ════════ 6. PENANAMAN MODAL ════════ --}}
@php $p = $penanaman; @endphp
<section class="cat c-pm">
  <div class="header">
    <h1>DAFTAR AKTIVITAS PELAYANAN &amp; PENGAWASAN PENANAMAN MODAL</h1>
    <h3>Periode: {{ $p['range_label'] }}</h3>
  </div>
  @if($p['items']->isEmpty())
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
        @foreach($p['items'] as $i => $it)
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
              @foreach($it->photos as $ph)
                @if($ph->is_image && $ph->path && Storage::disk('public')->exists($ph->path))
                  <img src="{{ Storage::disk('public')->path($ph->path) }}">
                @elseif($ph->is_link)
                  <div class="sub">🔗 {{ $ph->original_name ?: 'Lampiran' }}</div>
                @endif
              @endforeach
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</section>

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
