@props([
    'route' => null,       // hasil RouteBuilder::forDay()
    'points' => null,      // atau langsung array titik
    'road' => true,        // true = coba rute jalan (OSRM), gagal = garis lurus
    'size' => '',          // '', 'gm-sm', 'gm-lg'
    'distanceId' => null,  // id elemen tempat teks jarak ditulis
    'line' => true,        // false = pin saja, tanpa garis antar titik (peta rentang tanggal)
])

{{-- Peta Leaflet rute. Diinisialisasi resources/js/route-map.js. Lihat design.md bagian 5. --}}
@php $pts = $points ?? ($route['points'] ?? []); @endphp
<div {{ $attributes->merge(['class' => 'glass-map ' . $size]) }}
     data-map="route"
     data-points="{{ json_encode($pts) }}"
     data-road="{{ $road ? 1 : 0 }}"
     data-line="{{ $line ? 1 : 0 }}"
     @if($distanceId) data-distance-target="#{{ $distanceId }}" @endif></div>
