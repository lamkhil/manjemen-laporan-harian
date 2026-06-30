@php $collage = $collage ?? []; @endphp
@if(count($collage) > 0)
<div class="section">
  <h3>Dokumentasi Foto Pelayanan</h3>
  <table style="width:100%; border-collapse:collapse;">
    @foreach(array_chunk($collage, 4) as $row)
      <tr>
        @foreach($row as $abs)
          <td style="width:25%; padding:2px;">
            <img src="{{ $abs }}" style="width:100%; height:120px; object-fit:cover; border:1px solid #e5e7eb;">
          </td>
        @endforeach
        @for($k = count($row); $k < 4; $k++)<td style="width:25%;"></td>@endfor
      </tr>
    @endforeach
  </table>
</div>
@endif
