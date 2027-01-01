{{-- Status as icon, colour and word. Expects $status, an enum with badge(), icon() and label(); pass $large in page headers. --}}
<span class="st-badge {{ $status->badge() }} {{ ($large ?? false) ? 'st-badge-lg' : '' }}"><i class="bi {{ $status->icon() }}" aria-hidden="true"></i>{{ $status->label() }}</span>
