<nav class="lang" aria-label="{{ __('Language') }}">
    @foreach (\App\Support\Locale::AVAILABLE as $code => $name)
        <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" rel="nofollow" title="{{ $name }}"
           @if (app()->getLocale() === $code) aria-current="true" @endif>{{ ($short ?? false) ? mb_strtoupper($code) : $name }}</a>
    @endforeach
</nav>
