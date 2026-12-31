{{-- The four services. Expects $services: list of [href, icon, title, from]. --}}
<nav class="services" aria-label="{{ __('Our services') }}">
    @foreach ($services as $service)
        <a href="{{ $service['href'] }}">
            <i class="bi {{ $service['icon'] }}" aria-hidden="true"></i>
            <span>
                <strong>{{ __($service['title']) }}</strong>
                @if ($service['from'] !== null)
                    <small>{{ __('Delivery from :price', ['price' => config('mdms.currency.symbol').number_format($service['from'], 2)]) }}</small>
                @endif
            </span>
        </a>
    @endforeach
</nav>
