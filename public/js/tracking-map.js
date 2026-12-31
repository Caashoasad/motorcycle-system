/*
 * Order tracking map (Leaflet + OpenStreetMap tiles, no API key).
 *
 *   <div class="track-map" data-track-url="/customer/orders/5/tracking" data-status-target="#trackStatus"></div>
 *
 * Polls the JSON endpoint while the delivery is live (accepted / picked up /
 * on the way) and draws: pickup (orange), drop-off (navy), the driver's
 * current position and the trail driven so far. Polling stops by itself once
 * the delivery is finished, and pauses while the tab is hidden.
 */
(function () {
    'use strict';

    var POLL_MS = 10000;
    // Page language strings, set by partials/map-assets.blade.php.
    var text = window.trackingText;

    function pin(cls, iconHtml) {
        return L.divIcon({ className: 'map-pin ' + cls, html: iconHtml, iconSize: [34, 34], iconAnchor: [17, 17] });
    }

    function escapeHtml(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function init(el) {
        var url = el.dataset.trackUrl;
        var statusEl = el.dataset.statusTarget ? document.querySelector(el.dataset.statusTarget) : null;
        var map = L.map(el, { zoomControl: true, attributionControl: true, scrollWheelZoom: false });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        var layers = { pickup: null, dropoff: null, driver: null, trail: null };
        var fitted = false;
        var timer = null;

        function setStatus(html) { if (statusEl) statusEl.innerHTML = html; }

        function draw(data) {
            var bounds = [];

            [['pickup', 'pin-pickup', '<i class="bi bi-box-seam"></i>', text.pickup],
             ['dropoff', 'pin-dropoff', '<i class="bi bi-geo-alt-fill"></i>', text.dropoff]].forEach(function (d) {
                var p = data[d[0]];
                if (layers[d[0]]) { map.removeLayer(layers[d[0]]); layers[d[0]] = null; }
                if (p) {
                    layers[d[0]] = L.marker([p.lat, p.lng], { icon: pin(d[1], d[2]), title: d[3] })
                        .bindPopup('<strong>' + d[3] + '</strong><br>' + escapeHtml(p.label)).addTo(map);
                    bounds.push([p.lat, p.lng]);
                }
            });

            if (layers.trail) { map.removeLayer(layers.trail); layers.trail = null; }
            if (data.trail && data.trail.length > 1) {
                layers.trail = L.polyline(data.trail, { color: '#D97706', weight: 4, opacity: .85 }).addTo(map);
                data.trail.forEach(function (p) { bounds.push(p); });
            }

            var drv = data.driver;
            if (drv && drv.lat !== null) {
                var ll = [drv.lat, drv.lng];
                if (!layers.driver) {
                    layers.driver = L.marker(ll, { icon: pin('pin-driver', '<i class="bi bi-scooter"></i>'), title: text.driver, zIndexOffset: 1000 }).addTo(map);
                } else {
                    layers.driver.setLatLng(ll);
                }
                layers.driver.bindPopup('<strong>' + escapeHtml(drv.name) + '</strong><br>' + escapeHtml(text.updated.replace(':time', drv.updated_human)));
                bounds.push(ll);
            } else if (layers.driver) {
                map.removeLayer(layers.driver); layers.driver = null;
            }

            if (!fitted) {
                if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
                else if (bounds.length === 1) map.setView(bounds[0], 15);
                else map.setView(data.center, 13);
                fitted = true;
            }

            if (data.live && drv && drv.lat !== null) {
                setStatus('<span class="live-dot"></span> <strong>' + escapeHtml(drv.name) + '</strong>, ' +
                    escapeHtml(data.order_status_label) + ', ' + escapeHtml(text.updated.replace(':time', drv.updated_human)));
            } else if (data.live && drv) {
                setStatus('<i class="bi bi-hourglass-split"></i> ' + escapeHtml(text.waitingFor.replace(':name', drv.name)));
            } else if (data.live) {
                setStatus('<i class="bi bi-hourglass-split"></i> ' + escapeHtml(text.waiting));
            } else {
                setStatus('<i class="bi bi-flag-fill"></i> ' + escapeHtml(data.order_status_label) +
                    (data.trail && data.trail.length > 1 ? ', ' + escapeHtml(text.route) : ''));
            }

            return data.live;
        }

        function poll() {
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (data) {
                    var live = draw(data);
                    clearTimeout(timer);
                    if (live) timer = setTimeout(tick, POLL_MS);
                })
                .catch(function () {
                    setStatus('<i class="bi bi-wifi-off"></i> ' + escapeHtml(text.offline));
                    clearTimeout(timer);
                    timer = setTimeout(tick, POLL_MS * 2);
                });
        }

        function tick() { if (document.hidden) { timer = setTimeout(tick, POLL_MS); } else { poll(); } }

        poll();
        // Leaflet needs a size recalculation if the map was in a collapsed/hidden container.
        setTimeout(function () { map.invalidateSize(); }, 300);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!window.L) return;
        document.querySelectorAll('[data-track-url]').forEach(init);
    });
})();
