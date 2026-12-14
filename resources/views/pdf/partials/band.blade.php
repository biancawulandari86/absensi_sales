{{-- Band header PDF. Variabel: $brand, $title, $subtitle (boleh kosong), $printed (boleh kosong). --}}
<table class="band">
    <tr>
        <td>
            <div class="brand">{{ $brand }}</div>
            <div class="title">{{ $title }}</div>
            @if(!empty($subtitle))<div class="sub">{!! $subtitle !!}</div>@endif
        </td>
        @if(!empty($printed))<td class="printed">Dicetak<br>{{ $printed }}</td>@endif
    </tr>
</table>
