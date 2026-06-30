@php
  // Kolom "Perlu Perbaikan" sengaja disembunyikan pada rekap ini.
  // Kolom "Keterangan" hanya ditampilkan pada tabel per hari, bukan tabel Total.
  $tBm = 0; $tPr = 0; $tSl = 0; $tPrb = 0;
  foreach ($rows as $r) { $tBm += $r['berkas_masuk']; $tPr += $r['proses']; $tSl += $r['selesai']; $tPrb += $r['perlu_perbaikan']; }
  $showKet = (! ($is_total ?? false)) && ($cols['keterangan'] ?? false);
@endphp
<div class="vt-block">
  <div class="vt-cap {{ ($is_total ?? false) ? 'total' : '' }}">{{ $caption }}</div>
  <table class="vt">
    <thead>
      <tr>
        <th class="l">Jenis Layanan</th>
        <th style="width:80px;">Berkas Masuk</th>
        @if($cols['perlu_perbaikan'] ?? false)<th style="width:80px;">Perlu Perbaikan</th>@endif
        <th style="width:70px;">Proses</th>
        <th style="width:70px;">Selesai</th>
        @if($showKet)<th class="l">Keterangan</th>@endif
      </tr>
    </thead>
    <tbody>
      @forelse($rows as $r)
        <tr>
          <td class="l">{{ $r['name'] }}</td>
          <td>{{ $r['berkas_masuk'] }}</td>
          @if($cols['perlu_perbaikan'] ?? false)<td>{{ $r['perlu_perbaikan'] }}</td>@endif
          <td>{{ $r['proses'] }}</td>
          <td>{{ $r['selesai'] }}</td>
          @if($showKet)<td class="l">{{ $r['keterangan'] ?? '' }}</td>@endif
        </tr>
      @empty
        <tr><td class="l muted" colspan="{{ $showKet ? 5 : 4 }}">Tidak ada data.</td></tr>
      @endforelse
      <tr class="tot">
        <td class="l">Jumlah</td>
        <td>{{ $tBm }}</td>
        @if($cols['perlu_perbaikan'] ?? false)<td>{{ $tPrb }}</td>@endif
        <td>{{ $tPr }}</td>
        <td>{{ $tSl }}</td>
        @if($showKet)<td class="l"></td>@endif
      </tr>
    </tbody>
  </table>
</div>
