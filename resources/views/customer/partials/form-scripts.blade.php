<script>
    (function () {
        // Saved address vs. new address
        var choices = document.querySelectorAll('.js-address-choice');
        var newBlock = document.querySelector('.js-new-address');
        function syncAddress() {
            var picked = document.querySelector('.js-address-choice:checked');
            if (newBlock) newBlock.hidden = !!(picked && picked.value !== '');
        }
        choices.forEach(function (c) { c.addEventListener('change', syncAddress); });
        syncAddress();

        // "Use my location" buttons: data-lat / data-lng / data-msg are selectors
        document.querySelectorAll('.js-locate').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var msg = document.querySelector(btn.dataset.msg);
                if (!navigator.geolocation) { msg.textContent = {{ Js::from(__('Location is not supported by this browser.')) }}; return; }
                msg.textContent = {{ Js::from(__('Getting your location…')) }};
                navigator.geolocation.getCurrentPosition(function (pos) {
                    document.querySelector(btn.dataset.lat).value = pos.coords.latitude.toFixed(7);
                    document.querySelector(btn.dataset.lng).value = pos.coords.longitude.toFixed(7);
                    msg.textContent = {{ Js::from(__('Location added.')) }} + ' (±' + Math.round(pos.coords.accuracy) + ' m)';
                }, function () {
                    msg.textContent = {{ Js::from(__('Could not get your location. The address text is enough.')) }};
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        });

        // Prevent double submission
        document.querySelectorAll('form.js-once').forEach(function (f) {
            f.addEventListener('submit', function () {
                var b = f.querySelector('[type="submit"]');
                if (b) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + {{ Js::from(__('Sending…')) }}; }
            });
        });
    })();
</script>
