{{-- Leaflet + the MDMS tracking map script. Include on any page with a [data-track-url] element. --}}
@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script>
            window.trackingText = {{ Js::from([
                'pickup' => __('Pickup'),
                'dropoff' => __('Drop-off'),
                'driver' => __('Driver'),
                'updated' => __('updated :time', ['time' => ':time']),
                'waitingFor' => __("Waiting for :name's location…", ['name' => ':name']),
                'waiting' => __("Waiting for the driver's location…"),
                'route' => __('route driven shown in orange'),
                'offline' => __('Connection problem, retrying…'),
            ]) }};
        </script>
        <script src="{{ asset('js/tracking-map.js') }}"></script>
    @endpush
@endonce
