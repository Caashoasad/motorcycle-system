@extends('layouts.dashboard')

@section('title', 'Live tracking')

@include('partials.map-assets')

@section('content')
    <div class="d-flex flex-wrap align-items-end gap-3 mb-3">
        <div>
            <div class="page-eyebrow">Operations</div>
            <h1 class="page-title">Live tracking</h1>
            <p class="page-sub">Online drivers who shared their position in the last {{ $freshMinutes }} minutes. Refreshes every 15 seconds.</p>
        </div>
        <div class="ms-md-auto d-flex flex-wrap gap-2 small">
            <span class="chip"><span class="map-pin pin-driver-free d-inline-grid" style="width:16px;height:16px;border-width:2px;font-size:8px"></span> Free</span>
            <span class="chip"><span class="map-pin pin-driver-busy d-inline-grid" style="width:16px;height:16px;border-width:2px;font-size:8px"></span> On a job</span>
            <span class="chip"><span class="map-pin pin-dropoff d-inline-grid" style="width:16px;height:16px;border-width:2px;font-size:8px"></span> Job destination</span>
            <span class="chip" id="liveUpdated"><i class="bi bi-arrow-repeat"></i> Loading…</span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="d-card overflow-hidden">
                <div id="liveMap" class="track-map track-map-lg" role="img" aria-label="Map of online drivers"></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="d-card tracking-list" id="liveList" aria-live="polite">
                <div class="empty-state"><i class="bi bi-hourglass-split"></i>Loading drivers…</div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.L) return;
            var url = @json(route('admin.tracking.data'));
            var map = L.map('liveMap', { scrollWheelZoom: true });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
            var group = L.layerGroup().addTo(map), first = true, markers = {};
            var list = document.getElementById('liveList'), updated = document.getElementById('liveUpdated');

            function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
            function icon(cls, html) { return L.divIcon({ className: 'map-pin ' + cls, html: html, iconSize: [32, 32], iconAnchor: [16, 16] }); }

            function render(data) {
                group.clearLayers(); markers = {};
                var bounds = [];
                data.drivers.forEach(function (d) {
                    var busy = !!d.job;
                    var m = L.marker([d.lat, d.lng], { icon: icon(busy ? 'pin-driver-busy' : 'pin-driver-free', '<i class="bi bi-scooter"></i>'), title: d.name })
                        .bindPopup('<strong>' + esc(d.name) + '</strong> · ' + esc(d.plate) + '<br>' + (busy
                            ? esc(d.job.status) + ': <a href="' + esc(d.job.url) + '">' + esc(d.job.order_number) + '</a><br>To ' + esc(d.job.to)
                            : 'Free') + '<br><small>Updated ' + esc(d.updated_human) + '</small>')
                        .addTo(group);
                    markers[d.id] = m;
                    bounds.push([d.lat, d.lng]);
                    if (busy && d.job.to_lat !== null) {
                        L.marker([d.job.to_lat, d.job.to_lng], { icon: icon('pin-dropoff', '<i class="bi bi-geo-alt-fill"></i>'), title: d.job.order_number }).addTo(group);
                        L.polyline([[d.lat, d.lng], [d.job.to_lat, d.job.to_lng]], { color: '#14213D', weight: 2, dashArray: '6 6', opacity: .6 }).addTo(group);
                    }
                });
                if (first) {
                    if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
                    else if (bounds.length === 1) map.setView(bounds[0], 15);
                    else map.setView(data.center, 13);
                    first = false;
                }

                if (!data.drivers.length) {
                    list.innerHTML = '<div class="empty-state"><i class="bi bi-broadcast"></i>No online driver has shared a location recently.</div>';
                } else {
                    list.innerHTML = '<div class="d-card-head pb-2"><h2 class="d-card-title">' + data.drivers.length + ' driver(s) online</h2></div>' +
                        data.drivers.map(function (d) {
                            return '<button type="button" class="list-row w-100 text-start border-0 bg-transparent" data-driver="' + d.id + '">' +
                                '<span class="list-ico"><i class="bi bi-scooter"></i></span><span class="flex-grow-1 min-w-0">' +
                                '<span class="d-block fw-semibold text-truncate">' + esc(d.name) + '</span>' +
                                '<span class="d-block small text-body-secondary text-truncate">' + (d.job ? esc(d.job.order_number) + ' · ' + esc(d.job.status) : 'Free') +
                                ' · ' + esc(d.updated_human) + '</span></span>' +
                                '<span class="st-badge ' + (d.job ? 'warning' : 'success') + '">' + (d.job ? 'Busy' : 'Free') + '</span></button>';
                        }).join('');
                }
                updated.innerHTML = '<i class="bi bi-arrow-repeat"></i> Updated ' + esc(data.generated_at);
            }

            list.addEventListener('click', function (e) {
                var b = e.target.closest('[data-driver]');
                if (b && markers[b.dataset.driver]) { map.setView(markers[b.dataset.driver].getLatLng(), 16); markers[b.dataset.driver].openPopup(); }
            });

            function poll() {
                if (document.hidden) return;
                fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); }).then(render)
                    .catch(function () { updated.innerHTML = '<i class="bi bi-wifi-off"></i> Connection problem'; });
            }
            poll();
            setInterval(poll, 15000);
        });
    </script>
@endpush
