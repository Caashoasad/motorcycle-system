/*
 * Shares the driver's GPS position while they are online.
 *
 *   <span id="gpsStatus" data-gps-url="/driver/location"></span>
 *
 * Uses navigator.geolocation.watchPosition and sends at most one fix every
 * SEND_MS (or sooner after moving MIN_METERS). Browsers only allow this on
 * HTTPS or on localhost / 127.0.0.1.
 */
(function () {
    'use strict';

    var SEND_MS = 15000;
    var MIN_METERS = 40;

    function metersBetween(a, b) {
        var R = 6371000, toRad = Math.PI / 180;
        var dLat = (b.lat - a.lat) * toRad, dLng = (b.lng - a.lng) * toRad;
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(a.lat * toRad) * Math.cos(b.lat * toRad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.sqrt(h));
    }

    document.addEventListener('DOMContentLoaded', function () {
        var el = document.querySelector('[data-gps-url]');
        if (!el) return;

        var url = el.dataset.gpsUrl;
        var text = JSON.parse(el.dataset.text); // page language, set by driver/partials/gps.blade.php
        var token = document.querySelector('meta[name="csrf-token"]').content;
        var last = null, lastSent = 0, sending = false;

        function show(cls, text) { el.className = 'gps-status ' + cls; el.textContent = text; }

        if (!('geolocation' in navigator)) { show('off', text.unsupported); return; }
        if (!window.isSecureContext) { show('off', text.insecure); return; }

        show('wait', text.waiting);

        navigator.geolocation.watchPosition(function (pos) {
            var here = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            var now = Date.now();
            var moved = last ? metersBetween(last, here) : Infinity;
            if (sending || (now - lastSent < SEND_MS && moved < MIN_METERS)) return;

            sending = true;
            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    latitude: here.lat, longitude: here.lng,
                    heading: pos.coords.heading, speed_kmh: pos.coords.speed != null ? pos.coords.speed * 3.6 : null
                })
            }).then(function (r) {
                if (r.status === 409) { show('off', text.offline); return; }
                if (!r.ok) throw new Error(r.status);
                last = here; lastSent = now;
                show('on', text.sharing + ', ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
            }).catch(function () {
                show('wait', text.retry);
            }).finally(function () { sending = false; });
        }, function (err) {
            show('off', err.code === 1 ? text.denied : text.unavailable);
        }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 30000 });
    });
})();
