@extends('layouts.dashboard')

@section('title', __('Products'))

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-box-seam page-ico" aria-hidden="true"></i>{{ __('Products') }}</h1>
            <p class="page-sub">{{ __('Customers only see items marked available.') }}</p>
        </div>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-2" role="search">
                <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('Search products…') }}" aria-label="{{ __('Search products') }}">
            </form>
            <a href="{{ route('merchant.products.create') }}" class="btn btn-mdms text-nowrap"><i class="bi bi-plus-lg me-1"></i> {{ __('Add product') }}</a>
        </div>
    </div>

    @if ($merchant->status->value !== 'approved')
        <div class="info-strip attention mb-3">
            <i class="bi bi-hourglass-split"></i>
            <span>{{ __('Your business is') }} <strong>{{ $merchant->status->label() }}</strong>{{ __('. You can prepare products now; customers see them once an admin approves your business.') }}</span>
        </div>
    @endif

    <div class="d-card">
        @if ($products->isEmpty())
            <div class="empty-state">
                <i class="bi bi-box-seam"></i>
                {{ $q !== '' ? __('No products match “:query”.', ['query' => $q]) : __('No products yet.') }}
                <a href="{{ route('merchant.products.create') }}">{{ __('Add a product') }}</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Category') }}</th><th class="num">{{ __('Price') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Availability') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @foreach ($products as $p)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="product-thumb" style="width:44px;height:44px">
                                        @if ($p->image)
                                            <img src="{{ asset('storage/'.$p->image) }}" alt="" class="product-thumb" style="width:44px;height:44px">
                                        @else
                                            <i class="bi bi-box-seam"></i>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold">{{ $p->product_name }}</div>
                                        <div class="small text-body-secondary text-truncate" style="max-width: 320px">{{ $p->description }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $p->category?->category_name ?? '—' }}</td>
                            <td class="num price">{{ $cur }}{{ number_format((float) $p->price, 2) }}</td>
                            <td>
                                @if ($p->stocks->isEmpty())
                                    <span class="text-body-secondary">{{ __('Not counted') }}</span>
                                @elseif ($p->isSoldOut())
                                    <strong class="text-danger">{{ __('Sold out') }}</strong>
                                @else
                                    <strong>{{ $p->stocks->sum('quantity') }}</strong>
                                    @if ($empty = $p->stocks->where('quantity', 0)->count())
                                        <div class="small text-danger">{{ trans_choice(':count choice sold out|:count choices sold out', $empty) }}</div>
                                    @endif
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('merchant.products.toggle', $p) }}">
                                    @csrf @method('PATCH')
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="avail-{{ $p->id }}"
                                               @checked($p->availability === 'available') onchange="this.form.submit()">
                                        <label class="form-check-label small" for="avail-{{ $p->id }}">{{ __(ucfirst($p->availability)) }}</label>
                                    </div>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('merchant.products.edit', $p) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('merchant.products.destroy', $p) }}" class="d-inline"
                                      data-confirm="{{ __('Archive “:name”? It disappears from your menu; past orders are kept.', ['name' => $p->product_name]) }}"
                                      onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="{{ __('Archive') }} {{ $p->product_name }}"><i class="bi bi-archive"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $products->links() }}</div>
@endsection
