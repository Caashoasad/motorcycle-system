{{-- Logo and name. Expects $href; pass $light on dark backgrounds. --}}
@php($brandName = config('mdms.brand.name'))
<a href="{{ $href }}" class="brand {{ ($light ?? false) ? 'brand-light' : '' }}" aria-label="{{ $brandName }}, {{ __('home page') }}">
    <img src="{{ asset('img/site/logo-mark.png') }}" alt="" width="320" height="164" class="for-light">
    <img src="{{ asset('img/site/logo-mark-light.png') }}" alt="" width="320" height="164" class="for-dark">
    {{-- Two-tone like the lettering on the delivery boxes. --}}
    <span aria-hidden="true">{{ mb_substr($brandName, 0, -2) }}<b>{{ mb_substr($brandName, -2) }}</b></span>
</a>
