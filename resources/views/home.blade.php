@extends('layouts.app')

@section('title', 'Home')

@section('content')
    {{-- ================= HERO ================= --}}
    <section class="mdms-hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="hero-pill mb-3"><i class="bi bi-geo-alt-fill"></i> Now launching in {{ config('mdms.market.city') }}, {{ config('mdms.market.region') }}</span>
                    <h1 class="mb-3">Food, shopping and parcels, <span class="accent">delivered by motorcycle.</span></h1>
                    <p class="lead mb-4">
                        One platform connecting customers, restaurants &amp; shops, motorcycle drivers and administrators,
                        from placing an order to tracking it to your door.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        {{-- Guests are sent to sign in (or register) first, then straight back to ordering. --}}
                        <a href="{{ auth()->check() && auth()->user()->role !== \App\Enums\UserRole::Customer ? route('dashboard') : route('customer.services') }}" class="btn btn-mdms btn-lg px-4"><i class="bi bi-bag-check me-1"></i> Order now</a>
                        <a href="#services" class="btn btn-outline-light-orange btn-lg px-4"><i class="bi bi-grid me-1"></i> Explore services</a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="hero-photo">
                        <img src="{{ asset('img/delivery.jpeg') }}" alt="Delivery rider on a motorcycle carrying an insulated delivery box"
                             class="img-fluid" width="1344" height="756">
                        <span class="hero-photo-tag"><i class="bi bi-lightning-charge-fill"></i> Fast city delivery</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= LIVE KPIs (real database counts) ================= --}}
    <section class="container mdms-lift">
        <div class="row g-3">
            @php
                $kpis = [
                    ['icon' => 'bi-shop', 'label' => 'Approved merchants', 'key' => 'merchants'],
                    ['icon' => 'bi-person-badge', 'label' => 'Verified drivers', 'key' => 'drivers'],
                    ['icon' => 'bi-people', 'label' => 'Customers', 'key' => 'customers'],
                    ['icon' => 'bi-receipt', 'label' => 'Orders placed', 'key' => 'orders'],
                ];
            @endphp
            @foreach ($kpis as $kpi)
                <div class="col-6 col-lg-3">
                    <div class="mdms-card kpi-card d-flex align-items-center gap-3">
                        <div class="kpi-icon"><i class="bi {{ $kpi['icon'] }}"></i></div>
                        <div>
                            <div class="kpi-label">{{ $kpi['label'] }}</div>
                            <div class="kpi-value">{{ $stats ? number_format($stats[$kpi['key']]) : '—' }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ================= THE SIGNED-IN PERSON'S ORDERS ================= --}}
    @if ($myOrders)
        @php($cur = config('mdms.currency.symbol'))
        <section id="my-orders" class="container pt-5" aria-labelledby="my-orders-h">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                <div>
                    <h2 id="my-orders-h" class="section-title mb-1">{{ $myOrders['heading'] }}</h2>
                    <p class="section-sub mb-0">
                        Signed in as <strong>{{ auth()->user()->full_name }}</strong>
                        @if ($myOrders['active'])
                            · <span class="badge text-bg-warning">{{ $myOrders['active'] }} in progress</span>
                        @endif
                    </p>
                </div>
                <a href="{{ $myOrders['all_url'] }}" class="btn btn-outline-secondary btn-sm">View all <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="mdms-card my-orders">
                @forelse ($myOrders['items'] as $o)
                    <a href="{{ $o['url'] }}" class="my-order-row">
                        <span class="my-order-ico"><i class="bi bi-receipt"></i></span>
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-semibold text-truncate">{{ $o['title'] }}</span>
                            <span class="d-block small text-muted text-truncate">{{ $o['number'] }} · {{ $o['when']->format('j M, H:i') }} · to {{ $o['to'] }}</span>
                        </span>
                        <span class="badge rounded-pill text-bg-{{ $o['badge'] }}">{{ $o['status'] }}</span>
                        <span class="fw-semibold text-nowrap d-none d-sm-inline">{{ $cur }}{{ number_format($o['total'], 2) }}</span>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                @empty
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-bag d-block fs-3 mb-1"></i>
                        No orders yet.
                        @if (auth()->user()->role === \App\Enums\UserRole::Customer)
                            <a href="{{ route('customer.services') }}">Place your first order</a>.
                        @endif
                    </div>
                @endforelse
            </div>
        </section>
    @endif

    {{-- ================= SERVICES / ROLES ================= --}}
    <section id="services" class="container py-5">
        <h2 class="section-title">Two ways to deliver</h2>
        <p class="section-sub mb-4">Order from local merchants, or book a driver for anything you need moved.</p>
        <div class="row g-3 mb-5">
            <div class="col-md-6">
                <div class="mdms-card role-card">
                    <i class="bi bi-basket2 mb-2 d-block"></i>
                    <h5>Restaurant &amp; shop ordering</h5>
                    <p>Browse approved restaurants and shops, fill your cart and pay with cash, EVC Plus, eDahab or Golis.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mdms-card role-card">
                    <i class="bi bi-box-seam mb-2 d-block"></i>
                    <h5>On-demand delivery</h5>
                    <p>Request a motorcycle for parcels, documents, errands or a personal pickup between two locations.</p>
                </div>
            </div>
        </div>

        <h2 class="section-title">Built for every role</h2>
        <p class="section-sub mb-4">Each user gets a dashboard designed for their job.</p>
        <div class="row g-3">
            @foreach ([
                ['bi-person', 'Customers', 'Order, track deliveries live, save addresses and rate the service.'],
                ['bi-speedometer2', 'Drivers', 'Go online, accept jobs, navigate to pickup and drop-off, share GPS.'],
                ['bi-shop-window', 'Merchants', 'Manage the menu or catalogue, confirm and prepare incoming orders.'],
                ['bi-shield-lock', 'Administrators', 'Approve partners, dispatch drivers, manage payments and support.'],
            ] as [$icon, $title, $text])
                <div class="col-sm-6 col-lg-3">
                    <div class="mdms-card role-card">
                        <i class="bi {{ $icon }} mb-2 d-block"></i>
                        <h5>{{ $title }}</h5>
                        <p>{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ================= DRIVER CALL-TO-ACTION ================= --}}
    <section class="container pb-5">
        <div class="driver-cta">
            <div class="row g-0 align-items-center">
                <div class="col-md-5 align-self-stretch">
                    <img src="{{ asset('img/driver.jpeg') }}" alt="Smiling delivery rider with an insulated delivery bag giving a thumbs up"
                         class="driver-cta-img" width="535" height="460" loading="lazy">
                </div>
                <div class="col-md-7 p-4 p-lg-5">
                    <span class="hero-pill mb-3"><i class="bi bi-person-badge"></i> Drivers wanted in {{ config('mdms.market.city') }}</span>
                    <h2 class="text-white mb-3">Own a motorcycle? <span class="accent">Ride with us.</span></h2>
                    <p class="text-white-50 mb-4">
                        Choose when you go online, accept the deliveries that suit you, and get paid for every trip.
                        Register with your licence and motorcycle details; our team verifies every driver before the first job.
                    </p>
                    <ul class="list-unstyled text-white mb-0 d-grid gap-2">
                        <li><i class="bi bi-check-circle-fill text-mdms-orange me-2"></i>Flexible hours: available, busy or offline at a tap</li>
                        <li><i class="bi bi-check-circle-fill text-mdms-orange me-2"></i>Clear pickup and drop-off locations for every job</li>
                        <li><i class="bi bi-check-circle-fill text-mdms-orange me-2"></i>Full history of your completed deliveries</li>
                    </ul>
                    <a href="{{ route('register', ['as' => 'driver']) }}" class="btn btn-mdms btn-lg mt-4 px-4">
                        <i class="bi bi-scooter me-1"></i> Register as a driver
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= PRICING (from delivery_fee_rules) ================= --}}
    <section id="pricing" class="container pb-5">
        <h2 class="section-title">Delivery pricing</h2>
        <p class="section-sub mb-4">
            Current fee rules from the database. Fee = base fee + price per km × distance, never less than the minimum.
        </p>
        <div class="mdms-card p-3">
            @if ($feeRules->isEmpty())
                <p class="mb-0 text-muted"><i class="bi bi-info-circle me-1"></i> Pricing appears here once the database is migrated and seeded.</p>
            @else
                <div class="table-responsive">
                    <table class="table mdms-table">
                        <thead>
                        <tr>
                            <th>Service</th>
                            <th class="text-end">Base fee</th>
                            <th class="text-end">Per km</th>
                            <th class="text-end">Minimum</th>
                            <th class="text-end">Example: 5 km</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php($cur = config('mdms.currency.symbol'))
                        @foreach ($feeRules as $row)
                            <tr>
                                <td><span class="badge badge-soft-navy">{{ $row['type']->label() }}</span></td>
                                @if ($row['rule'])
                                    <td class="text-end">{{ $cur }}{{ number_format((float) $row['rule']->base_fee, 2) }}</td>
                                    <td class="text-end">{{ $cur }}{{ number_format((float) $row['rule']->price_per_km, 2) }}</td>
                                    <td class="text-end">{{ $cur }}{{ number_format((float) $row['rule']->min_fee, 2) }}</td>
                                    <td class="text-end fw-semibold">{{ $cur }}{{ number_format($row['rule']->feeFor(5, 4), 2) }}</td>
                                @else
                                    <td colspan="4" class="text-end text-muted">No active rule</td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

@endsection
