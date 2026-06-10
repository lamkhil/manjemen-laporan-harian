@if(isset($rows) && count($rows) > 0)
  @php
    $tBm = 0; $tPp = 0; $tPr = 0; $tSl = 0;
    foreach ($rows as $r) { $tBm += $r['berkas_masuk']; $tPp += $r['perlu_perbaikan']; $tPr += $r['proses']; $tSl += $r['selesai']; }
  @endphp
  <div style="margin-top:12px;">
    <div style="font-weight:700; font-size:12px; margin-bottom:4px;">Rekap Proses Verifikasi Teknis (Perizinan)</div>
    <table style="width:100%; border-collapse:collapse; font-size:10px;">
      <thead>
        <tr style="background:#f1f5f9;">
          <th style="text-align:left; padding:4px 6px; border:1px solid #e2e8f0;">Jenis Layanan</th>
          <th style="padding:4px 6px; border:1px solid #e2e8f0; width:80px;">Berkas Masuk</th>
          <th style="padding:4px 6px; border:1px solid #e2e8f0; width:80px;">Perlu Perbaikan</th>
          <th style="padding:4px 6px; border:1px solid #e2e8f0; width:64px;">Proses</th>
          <th style="padding:4px 6px; border:1px solid #e2e8f0; width:64px;">Selesai</th>
        </tr>
      </thead>
      <tbody>
        @foreach($rows as $r)
          <tr>
            <td style="padding:4px 6px; border:1px solid #e2e8f0;">{{ $r['name'] }}</td>
            <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $r['berkas_masuk'] }}</td>
            <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $r['perlu_perbaikan'] }}</td>
            <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $r['proses'] }}</td>
            <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $r['selesai'] }}</td>
          </tr>
        @endforeach
        <tr style="background:#f8fafc; font-weight:700;">
          <td style="padding:4px 6px; border:1px solid #e2e8f0;">TOTAL KESELURUHAN</td>
          <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $tBm }}</td>
          <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $tPp }}</td>
          <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $tPr }}</td>
          <td style="text-align:center; padding:4px 6px; border:1px solid #e2e8f0;">{{ $tSl }}</td>
        </tr>
      </tbody>
    </table>
  </div>
@endif
