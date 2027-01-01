{{-- GPS sharing indicator + script. Shown only for verified drivers who are not offline. --}}
@php($gpsProfile = auth()->user()->driverProfile)
@if ($gpsProfile && $gpsProfile->verification_status === \App\Enums\ApprovalStatus::Approved
    && $gpsProfile->availability !== \App\Enums\DriverAvailability::Offline)
    <span id="gpsStatus" class="gps-status wait" data-gps-url="{{ route('driver.location') }}" role="status"
          data-text="{{ json_encode([
              'unsupported' => __('GPS is not supported on this device'), 'insecure' => __('GPS needs HTTPS'), 'waiting' => __('Waiting for GPS…'),
              'offline' => __('Offline: location not shared'), 'sharing' => __('Sharing location'), 'retry' => __('Location not sent, retrying…'),
              'denied' => __('Location permission denied'), 'unavailable' => __('GPS unavailable'),
          ]) }}">{{ __('GPS…') }}</span>
    @once
        @push('scripts')
            <script src="{{ asset('js/driver-gps.js') }}"></script>
        @endpush
    @endonce
@endif
