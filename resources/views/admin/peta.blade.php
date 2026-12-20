@extends('layouts.admin')

@section('title', 'Peta Sebaran Laporan')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #map {
        height: 600px;
        border-radius: 8px;
    }
</style>
@endpush

@section('content')
<div class="card">
    <div class="card-body">
        <div id="map"></div>
        <p class="text-muted mt-2 mb-0">Jumlah laporan dengan koordinat: {{ count($markers) }}</p>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    var markers = @json($markers);

    var map = L.map('map').setView([-3.3194, 114.5908], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

    var bounds = [];
    markers.forEach(function(m) {
        L.marker([m.lat, m.lng]).addTo(map).bindPopup(
            '<div class="text-center"><img src="' + m.foto + '" width="120"><br>' +
            '<strong>NIK: ' + m.nik + '</strong></div>'
        );
        bounds.push([m.lat, m.lng]);
    });

    // Zoom otomatis ke semua marker
    if (bounds.length > 0) {
        map.fitBounds(bounds, {
            padding: [40, 40],
            maxZoom: 15
        });
    }
</script>
@endpush