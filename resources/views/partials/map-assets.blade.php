{{-- Leaflet + the MDMS tracking map script. Include on any page with a [data-track-url] element. --}}
@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script src="{{ asset('js/tracking-map.js') }}"></script>
    @endpush
@endonce
