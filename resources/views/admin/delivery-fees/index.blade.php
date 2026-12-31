@extends('layouts.dashboard')

@section('title', __('Delivery fees'))

@section('content')
    <div class="mb-4">
        <h1 class="page-title"><i class="bi bi-calculator page-ico" aria-hidden="true"></i>{{ __('Delivery fees') }}</h1>
        <p class="page-sub">{{ __('Schedule versioned delivery pricing by service. Existing rules are retained for audit and past quotes.') }}</p>
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-1"><i class="bi bi-calendar-plus" aria-hidden="true"></i>{{ __('Schedule a new fee') }}</h2>
                    <p class="d-card-sub mb-3">{{ __('The previous active rule ends one second before this rule begins.') }}</p>
                    <form method="POST" action="{{ route('admin.delivery-fees.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="service_type" class="form-label fw-medium"><i class="bi bi-grid" aria-hidden="true"></i>{{ __('Service') }}</label>
                            <select id="service_type" name="service_type" class="form-select @error('service_type') is-invalid @enderror" required>
                                @foreach (\App\Enums\OrderType::cases() as $type)
                                    <option value="{{ $type->value }}" @selected(old('service_type') === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                            @error('service_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-2">
                            <div class="col-6 mb-3">
                                <label for="base_fee" class="form-label fw-medium"><i class="bi bi-cash-coin" aria-hidden="true"></i><i class="bi bi-cash-coin" aria-hidden="true"></i>{{ __('Base fee') }} ({{ config('mdms.currency.code') }})</label>
                                <input id="base_fee" name="base_fee" type="number" step="0.01" min="0" max="99999999.99" value="{{ old('base_fee', '1.50') }}" class="form-control @error('base_fee') is-invalid @enderror" required>
                                @error('base_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 mb-3">
                                <label for="price_per_km" class="form-label fw-medium"><i class="bi bi-signpost-2" aria-hidden="true"></i>{{ __('Per km') }}</label>
                                <input id="price_per_km" name="price_per_km" type="number" step="0.01" min="0" max="99999999.99" value="{{ old('price_per_km', '0.80') }}" class="form-control @error('price_per_km') is-invalid @enderror" required>
                                @error('price_per_km')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 mb-3">
                                <label for="min_fee" class="form-label fw-medium"><i class="bi bi-arrow-down-circle" aria-hidden="true"></i>{{ __('Minimum fee') }}</label>
                                <input id="min_fee" name="min_fee" type="number" step="0.01" min="0" max="99999999.99" value="{{ old('min_fee', '1.50') }}" class="form-control @error('min_fee') is-invalid @enderror" required>
                                @error('min_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 mb-3">
                                <label for="effective_from" class="form-label fw-medium"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('Starts at') }}</label>
                                <input id="effective_from" name="effective_from" type="datetime-local" value="{{ old('effective_from', now()->addMinutes(2)->format('Y-m-d\TH:i')) }}" class="form-control @error('effective_from') is-invalid @enderror" required>
                                @error('effective_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-calendar-plus me-1"></i> {{ __('Schedule fee') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="d-card">
                @if ($rules->isEmpty())
                    <div class="empty-state"><i class="bi bi-calculator"></i>{{ __('No fee rules found. Create the first rule.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table d-table align-middle">
                            <thead><tr><th>{{ __('Service') }}</th><th class="num">{{ __('Base') }}</th><th class="num">{{ __('Per km') }}</th><th class="num">{{ __('Minimum') }}</th><th>{{ __('Effective window') }}</th><th>{{ __('Status') }}</th></tr></thead>
                            <tbody>
                            @foreach ($rules as $rule)
                                @php($current = $rule->is_active && $rule->effective_from->lte(now()) && ($rule->effective_to === null || $rule->effective_to->gte(now())))
                                <tr>
                                    <td class="fw-semibold"><i class="bi {{ $rule->service_type->icon() }} text-mdms-orange me-2" aria-hidden="true"></i>{{ $rule->service_type->label() }}</td>
                                    <td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $rule->base_fee, 2) }}</td>
                                    <td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $rule->price_per_km, 2) }}</td>
                                    <td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $rule->min_fee, 2) }}</td>
                                    <td class="small text-nowrap">
                                        {{ $rule->effective_from->translatedFormat('j M Y, H:i') }}
                                        <span class="text-body-secondary">{{ __('to') }} {{ $rule->effective_to?->translatedFormat('j M Y, H:i') ?? __('No end date') }}</span>
                                    </td>
                                    <td>
                                        @if ($current)
                                            <span class="st-badge success"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('Current') }}</span>
                                        @elseif ($rule->is_active && $rule->effective_from->isFuture())
                                            <span class="st-badge info"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('Scheduled') }}</span>
                                        @elseif (! $rule->is_active)
                                            <span class="st-badge secondary"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('Inactive') }}</span>
                                        @else
                                            <span class="st-badge secondary"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('Expired') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
