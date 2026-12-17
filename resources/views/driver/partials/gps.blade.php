{{-- GPS sharing indicator + script. Shown only for verified drivers who are not offline. --}}
@php($gpsProfile = auth()->user()->driverProfile)
@if ($gpsProfile && $gpsProfile->verification_status === \App\Enums\ApprovalStatus::Approved
    && $gpsProfile->availability !== \App\Enums\DriverAvailability::Offline)
    <span id="gpsStatus" class="gps-status wait" data-gps-url="{{ route('driver.location') }}" role="status">GPS…</span>
    @once
        @push('scripts')
            <script src="{{ asset('js/driver-gps.js') }}"></script>
        @endpush
    @endonce
@endif
