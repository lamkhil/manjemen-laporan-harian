<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Survei Pengendalian Gratifikasi</title>
<style>
  @page { margin: 24px 24px 36px 24px; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111827; margin: 0; }
  .muted { color: #6b7280; }
  .header { border-bottom: 2px solid #0c4a6e; padding-bottom: 8px; margin-bottom: 10px; text-align: center; }
  .header h1 { margin: 0; font-size: 16px; letter-spacing: .5px; color: #0c4a6e; }
  .header .meta { margin-top: 3px; font-size: 11px; color: #374151; }

  .cards { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  .cards td { width: 25%; border: 1px solid #e5e7eb; border-radius: 4px; padding: 8px 10px; text-align: center; }
  .cards .lbl { font-size: 10px; color: #6b7280; }
  .cards .val { font-size: 18px; font-weight: 700; color: #0c4a6e; margin-top: 2px; }

  .compliance { border: 1px solid #bae6fd; background: #f0f9ff; border-radius: 4px; padding: 8px 10px; margin-bottom: 12px; }
  .compliance .t { font-weight: 700; color: #0c4a6e; }

  .section-title { background: #0c4a6e; color: #fff; padding: 5px 9px; font-weight: 700; font-size: 12px; border-radius: 3px; margin: 14px 0 8px 0; }

  .grid { width: 100%; border-collapse: separate; border-spacing: 8px 0; }
  .grid > tbody > tr > td { width: 50%; vertical-align: top; }

  table.count { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
  table.count caption { caption-side: top; text-align: left; font-weight: 700; font-size: 11px; color: #334155; padding: 4px 0; }
  table.count th, table.count td { border: 1px solid #e5e7eb; padding: 3px 6px; font-size: 10.5px; }
  table.count th { background: #f1f5f9; text-align: left; }
  table.count td.num, table.count th.num { text-align: right; width: 56px; }
  table.count tfoot td { font-weight: 700; background: #f8fafc; }

  table.detail { width: 100%; border-collapse: collapse; }
  table.detail th, table.detail td { border: 1px solid #e5e7eb; padding: 3px 5px; font-size: 9.5px; }
  table.detail th { background: #0c4a6e; color: #fff; text-align: left; }
  table.detail tr:nth-child(even) td { background: #f8fafc; }
  .pill-ada { color: #b45309; font-weight: 700; }
  .pill-tidak { color: #047857; font-weight: 700; }

  .footer-page { position: fixed; bottom: -22px; left: 0; right: 0; text-align: center; color: #2563eb; font-size: 9px; font-weight: 700; }
</style>
</head>
<body>

@php
  $bentukLabel = function ($s) {
      if (! $s->ada_gratifikasi) return '–';
      return $s->bentuk === 'Lainnya' ? ($s->bentuk_lain ?: 'Lainnya') : ($s->bentuk ?: '-');
  };
  $pemberiLabel = function ($s) {
      if (! $s->ada_gratifikasi) return '–';
      return $s->pemberi === 'Lainnya' ? ($s->pemberi_lain ?: 'Lainnya') : ($s->pemberi ?: '-');
  };
  $tables = [
      ['Per Jenis Pemberian', 'Jenis', $agg['by_bentuk']],
      ['Per Pemberi', 'Pemberi', $agg['by_pemberi']],
      ['Per Tujuan Pemberian', 'Tujuan', $agg['by_tujuan']],
      ['Per Perkiraan Nilai', 'Nilai', $agg['by_nilai']],
      ['Status Pelaporan', 'Status', $agg['by_pelaporan']],
      ['Per Unit (Bidang)', 'Bidang', $agg['by_bidang']],
      ['Per Sub Bidang', 'Sub Bidang', $agg['by_sub_bidang']],
  ];
@endphp

<div class="header">
  <h1>REKAP SURVEI PENGENDALIAN GRATIFIKASI</h1>
  <div class="meta">DPMPTSP Surabaya · {{ $scope_label }} · Periode: {{ $period_label }}</div>
  <div class="meta muted">Dicetak: {{ $generated_at }}</div>
</div>

{{-- Ringkasan (sesuai tampilan halaman) --}}
<table class="cards">
  <tr>
    <td><div class="lbl">Total Survei</div><div class="val">{{ number_format($agg['total_surveys'], 0, ',', '.') }}</div></td>
    <td><div class="lbl">Ada Gratifikasi</div><div class="val">{{ number_format($agg['total_ada'], 0, ',', '.') }}</div></td>
    <td><div class="lbl">Tidak Ada</div><div class="val">{{ number_format($agg['total_tidak'], 0, ',', '.') }}</div></td>
    <td><div class="lbl">% Ada Gratifikasi</div><div class="val">{{ $agg['pct_ada'] }}%</div></td>
  </tr>
</table>

@php $c = $agg['compliance']; @endphp
<div class="compliance">
  <span class="t">Kepatuhan Pengisian Pekan Ini ({{ $c['pct_patuh'] }}%)</span>
  — {{ number_format($c['sudah_isi'], 0, ',', '.') }} dari {{ number_format($c['eligible'], 0, ',', '.') }} pegawai sudah mengisi,
  belum mengisi: <b>{{ number_format($c['belum_isi'], 0, ',', '.') }}</b>.
</div>

{{-- Tabel agregat ringkas, dua kolom --}}
<table class="grid">
  <tbody>
    @foreach(collect($tables)->chunk(2) as $pair)
      <tr>
        @foreach($pair as $t)
          @php [$title, $label, $rows] = $t; $sum = collect($rows)->sum('total'); @endphp
          <td>
            <table class="count">
              <caption>{{ $title }}</caption>
              <thead><tr><th>{{ $label }}</th><th class="num">Jumlah</th></tr></thead>
              <tbody>
                @forelse($rows as $r)
                  <tr><td>{{ $r->name ?: '—' }}</td><td class="num">{{ number_format($r->total, 0, ',', '.') }}</td></tr>
                @empty
                  <tr><td colspan="2" class="muted">Tidak ada data.</td></tr>
                @endforelse
              </tbody>
              @if(count($rows) > 0)
                <tfoot><tr><td>Total</td><td class="num">{{ number_format($sum, 0, ',', '.') }}</td></tr></tfoot>
              @endif
            </table>
          </td>
        @endforeach
        @if($pair->count() === 1)<td></td>@endif
      </tr>
    @endforeach
  </tbody>
</table>

{{-- Daftar detail --}}
<div class="section-title">Daftar Detail Survei</div>
@if($detail_total > $detail_cap)
  <p class="muted" style="margin:0 0 6px 0;">Menampilkan {{ number_format($detail_cap, 0, ',', '.') }} dari {{ number_format($detail_total, 0, ',', '.') }} entri (dibatasi). Persempit periode untuk daftar lengkap.</p>
@endif
<table class="detail">
  <thead>
    <tr>
      <th style="width:24px;">No</th>
      <th style="width:62px;">Tanggal</th>
      <th>Pegawai</th>
      <th>Unit / Sub Bidang</th>
      <th style="width:52px;">Status</th>
      <th>Jenis</th>
      <th>Pemberi</th>
      <th>Perkiraan Nilai</th>
      <th style="width:64px;">Pelaporan</th>
    </tr>
  </thead>
  <tbody>
    @forelse($detail as $i => $s)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ optional($s->survey_date)->format('d-m-Y') }}</td>
        <td>{{ $s->user->name ?? '-' }}</td>
        <td>{{ $s->subBidang->name ?? $s->bidang->name ?? '-' }}</td>
        <td>
          @if($s->ada_gratifikasi)<span class="pill-ada">Ada</span>@else<span class="pill-tidak">Tidak</span>@endif
        </td>
        <td>{{ $bentukLabel($s) }}</td>
        <td>{{ $pemberiLabel($s) }}</td>
        <td>{{ $s->ada_gratifikasi ? ($s->nilai_perkiraan ?: '-') : '–' }}</td>
        <td>{{ $s->ada_gratifikasi ? ($s->sudah_dilaporkan ? 'Dilaporkan' : 'Belum') : '–' }}</td>
      </tr>
    @empty
      <tr><td colspan="9" class="muted" style="text-align:center;padding:10px;">Tidak ada data pada periode ini.</td></tr>
    @endforelse
  </tbody>
</table>

<div class="footer-page">LaporCak · DPMPTSP Surabaya</div>

</body>
</html>
