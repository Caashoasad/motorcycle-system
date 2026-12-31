{{--
    Filter tabs with counts. Expects: $route, $counts (status => n), $current, $extra (other query params to keep).
--}}
@php($total = $counts->sum())
<ul class="nav nav-pills filter-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ ! $current ? 'active' : '' }}" href="{{ route($route, $extra) }}">
            <i class="bi bi-list-ul" aria-hidden="true"></i>{{ __('All') }} <span class="tab-count">{{ $total }}</span>
        </a>
    </li>
    @foreach (['pending' => __('Pending'), 'approved' => __('Approved'), 'rejected' => __('Rejected')] as $value => $label)
        <li class="nav-item">
            <a class="nav-link {{ $current === $value ? 'active' : '' }}" href="{{ route($route, $extra + ['status' => $value]) }}">
                <i class="bi {{ \App\Enums\ApprovalStatus::from($value)->icon() }}" aria-hidden="true"></i>{{ $label }} <span class="tab-count {{ $value === 'pending' && ($counts[$value] ?? 0) ? 'attention' : '' }}">{{ $counts[$value] ?? 0 }}</span>
            </a>
        </li>
    @endforeach
</ul>
