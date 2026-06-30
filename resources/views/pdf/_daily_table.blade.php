{{-- Tabel pivot harian (flat) untuk Pengunjung Online MPP & Klinik Investasi.
     Param: $p (payload: days/rows/col_totals/grand_total), $multiDay (bool), $empty (string). --}}
@if(count($p['rows']) === 0)
  <div class="muted" style="text-align:center; padding: 40px 0;">{{ $empty }}</div>
@else
  <table class="rk">
    <thead>
      <tr>
        <th class="no" rowspan="2">No</th>
        <th class="l" style="width:22%;" rowspan="2">Jenis Pelayanan</th>
        @foreach($p['days'] as $d)<th class="dow">{{ $d['dow'] }}</th>@endforeach
        @if($multiDay)<th style="width:60px;" rowspan="2">Total Pengunjung</th>@endif
      </tr>
      <tr>
        @foreach($p['days'] as $d)<th>{{ $d['label'] }}</th>@endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($p['rows'] as $row)
        <tr>
          <td class="no">{{ $row['no'] }}</td>
          <td class="l">{{ $row['name'] }}</td>
          @foreach($row['cells'] as $c)<td>{{ $c }}</td>@endforeach
          @if($multiDay)<td class="tot">{{ $row['total'] }}</td>@endif
        </tr>
      @endforeach
      <tr class="grand">
        <td></td>
        <td class="l">Total Pengunjung</td>
        @foreach($p['col_totals'] as $c)<td>{{ $c }}</td>@endforeach
        @if($multiDay)<td>{{ $p['grand_total'] }}</td>@endif
      </tr>
    </tbody>
  </table>
@endif
