{{-- Language choice. Pass $short in headers for a globe button with a menu; footers list the names. --}}
@php($current = app()->getLocale())
@if ($short ?? false)
    <div class="dropdown">
        <button class="lang-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Language') }}"
                aria-label="{{ __('Language') }}: {{ \App\Support\Locale::AVAILABLE[$current] }}">
            <i class="bi bi-globe2" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm lang-menu">
            @foreach (\App\Support\Locale::AVAILABLE as $code => $name)
                <li>
                    <a class="dropdown-item" href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" rel="nofollow"
                       @if ($current === $code) aria-current="true" @endif>{{ $name }}@if ($current === $code)<i class="bi bi-check-lg" aria-hidden="true"></i>@endif</a>
                </li>
            @endforeach
        </ul>
    </div>
@else
    <nav class="lang" aria-label="{{ __('Language') }}">
        @foreach (\App\Support\Locale::AVAILABLE as $code => $name)
            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" rel="nofollow"
               @if ($current === $code) aria-current="true" @endif>{{ $name }}</a>
        @endforeach
    </nav>
@endif
