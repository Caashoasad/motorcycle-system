{{-- Icon shortcuts at the top of a dashboard. Expects $links: list of [url, icon, label, ?count]. --}}
<nav class="quick" aria-label="{{ __('Shortcuts') }}">
    @foreach ($links as $link)
        <a href="{{ $link[0] }}">
            <span class="quick-ico"><i class="bi {{ $link[1] }}" aria-hidden="true"></i>@if ($link[3] ?? 0)<b>{{ $link[3] }}</b>@endif</span>
            <span>{{ $link[2] }}</span>
        </a>
    @endforeach
</nav>
