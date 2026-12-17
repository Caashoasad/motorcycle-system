@extends('layouts.customer')

@section('title', 'Home')

@php
    $cur = config('mdms.currency.symbol');
    $firstName = \Illuminate\Support\Str::before(trim($user->full_name), ' ') ?: $user->full_name;
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $flow = ['pending', 'confirmed', 'preparing', 'ready', 'assigned', 'picked_up', 'on_the_way', 'delivered'];
@endphp

@section('content')
    {{-- ================= Hero ================= --}}
    <section class="store-hero mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7 position-relative" style="z-index:1">
                <span class="eyebrow"><i class="bi bi-geo-alt-fill"></i> Delivering in {{ config('mdms.market.city') }}</span>
                <h1>{{ $greeting }}, {{ $firstName }}.<br><span class="accent">What can we bring you today?</span></h1>
                <p class="lead">Meals, groceries, parcels or a ride, picked up and delivered by motorcycle.</p>

                <form method="GET" action="{{ route('customer.services') }}" role="search" class="hero-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <label for="hero-q" class="visually-hidden">Search food, shops, products or services</label>
                    <input id="hero-q" type="search" name="q" placeholder="Search food, shops or products…" autocomplete="off">
                    <button class="btn btn-mdms" type="submit">Search</button>
                </form>
                <div class="hero-quick" aria-label="Popular searches">
                    @foreach (['Rice', 'Pizza', 'Groceries', 'Pharmacy', 'Send a parcel'] as $term)
                        <a href="{{ route('customer.services', ['q' => $term]) }}">{{ $term }}</a>
                    @endforeach
                </div>

                <div class="hero-address">
                    <i class="bi bi-geo-alt text-mdms-orange"></i>
                    @if ($defaultAddress)
                        <span>Delivering to <strong>{{ $defaultAddress->address_name ?? 'your saved address' }}</strong></span>
                        <a href="{{ route('customer.addresses.index') }}">Change</a>
                    @else
                        <span>You'll enter your delivery address and phone at checkout.</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="store-hero-img">
                    <img src="{{ asset('img/delivery.jpeg') }}" alt="Delivery rider on a motorcycle carrying an insulated delivery box" width="1344" height="756">
                    <span class="tag"><i class="bi bi-lightning-charge-fill"></i> Fast city delivery</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= Active orders ================= --}}
    @if ($activeOrders->isNotEmpty())
        <section class="mb-4" aria-labelledby="active-h">
            <div class="section-head">
                <div><h2 id="active-h">On its way</h2><p>Live progress of your open orders.</p></div>
            </div>
            <div class="row g-3">
                @foreach ($activeOrders as $o)
                    @php
                        $steps = $o->merchant_id
                            ? ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'preparing' => 'Preparing', 'on_the_way' => 'On the way', 'delivered' => 'Delivered']
                            : ['pending' => 'Requested', 'assigned' => 'Driver assigned', 'picked_up' => 'Picked up', 'on_the_way' => 'On the way', 'delivered' => 'Delivered'];
                        $reached = array_search($o->status->value, $flow, true);
                    @endphp
                    <div class="col-lg-{{ $activeOrders->count() === 1 ? '12' : '6' }}">
                        <a href="{{ route('customer.orders.show', $o) }}" class="track-card h-100">
                            <div class="d-flex align-items-start gap-3">
                                <span class="kpi-ico"><i class="bi bi-scooter"></i></span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $o->merchant?->shop_name ?? $o->order_type->label() }}</div>
                                    <div class="small text-body-secondary text-truncate">{{ $o->order_number }} · to {{ $o->delivery_address }}</div>
                                </div>
                                <span class="st-badge {{ $o->status->badge() }} flex-shrink-0">{{ $o->status->label() }}</span>
                            </div>
                            <div class="track-steps" role="img" aria-label="Order progress: {{ $o->status->label() }}">
                                @foreach ($steps as $key => $label)
                                    <div class="seg {{ $reached !== false && array_search($key, $flow, true) <= $reached ? 'done' : '' }}">
                                        <div class="bar"></div><div class="lbl">{{ $label }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= Services ================= --}}
    <section class="mb-5" aria-labelledby="svc-h">
        <div class="section-head">
            <div><h2 id="svc-h">Our services</h2><p>Pick what you need. Delivery fees are shown before you confirm.</p></div>
            <a href="{{ route('customer.services') }}" class="link">See all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-3">
            @foreach ($services as $s)
                <div class="col-6 col-lg-3">
                    <a href="{{ $s['href'] }}" class="svc-tile">
                        <span class="ico"><i class="bi {{ $s['icon'] }}"></i></span>
                        <h3>{{ $s['title'] }}</h3>
                        <p class="d-none d-sm-block">{{ $s['text'] }}</p>
                        <div class="foot">
                            <span class="from">
                                @if ($s['from'] !== null) Delivery from <strong>{{ $cur }}{{ number_format($s['from'], 2) }}</strong> @else {{ $s['cta'] }} @endif
                            </span>
                            <span class="go" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ================= Restaurants & shops ================= --}}
    <section class="mb-5" aria-labelledby="shops-h">
        <div class="section-head">
            <div><h2 id="shops-h">Restaurants &amp; shops</h2><p>Approved local businesses delivering now.</p></div>
            @if ($merchants->isNotEmpty())
                <a href="{{ route('customer.services') }}" class="link">View all <i class="bi bi-arrow-right"></i></a>
            @endif
        </div>
        @if ($merchants->isEmpty())
            <div class="d-card empty-state">
                <i class="bi bi-shop"></i>
                Restaurants and shops are joining {{ config('mdms.brand.name') }} soon. Meanwhile you can
                <a href="{{ route('customer.request.create', ['type' => 'parcel_delivery']) }}">send a parcel</a> or
                <a href="{{ route('customer.request.create', ['type' => 'personal_pickup']) }}">request a pickup</a>.
            </div>
        @else
            <div class="row g-3">
                @foreach ($merchants as $m)
                    <div class="col-sm-6 col-lg-4">
                        <a href="{{ route('customer.merchants.show', $m) }}" class="shop-card">
                            <div class="shop-cover {{ $m->shop_type->value }}">
                                <span class="type"><i class="bi {{ $m->shop_type->value === 'restaurant' ? 'bi-egg-fried' : 'bi-basket2' }} me-1"></i>{{ $m->shop_type->label() }}</span>
                            </div>
                            <span class="shop-logo">{{ mb_strtoupper(mb_substr($m->shop_name, 0, 1)) }}</span>
                            <div class="shop-body">
                                <div class="name text-truncate">{{ $m->shop_name }}</div>
                                <div class="meta text-truncate"><i class="bi bi-geo-alt me-1"></i>{{ $m->address }}</div>
                                <div class="meta mt-1"><i class="bi bi-grid me-1"></i>{{ $m->products_count }} item{{ $m->products_count === 1 ? '' : 's' }} available</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ================= How it works (first-time customers) ================= --}}
    @if ($user->orders_count === 0)
        <section class="d-card p-4 mb-5" aria-labelledby="how-h">
            <h2 id="how-h" class="h5 fw-bold mb-4" style="color: var(--d-heading)">How ordering works</h2>
            <div class="row g-4">
                @foreach ([
                    ['Choose', 'Search a restaurant or shop and add items to your cart, or book a parcel or pickup.'],
                    ['Tell us where', 'At checkout we ask for your delivery address and the phone number the driver should call.'],
                    ['Track it', 'Follow every step until it arrives, then rate the delivery.'],
                ] as $i => [$title, $text])
                    <div class="col-md-4">
                        <div class="how-step">
                            <span class="n">{{ $i + 1 }}</span>
                            <div><h3>{{ $title }}</h3><p>{{ $text }}</p></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= Recent orders + account ================= --}}
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="d-card h-100">
                <div class="d-card-head pb-2">
                    <div><h2 class="d-card-title">Recent orders</h2><p class="d-card-sub">Your last five orders and requests.</p></div>
                    @if ($recentOrders->isNotEmpty())
                        <a href="{{ route('customer.orders.index') }}" class="ms-auto small fw-semibold">View all</a>
                    @endif
                </div>
                @forelse ($recentOrders as $o)
                    <a href="{{ route('customer.orders.show', $o) }}" class="list-row text-decoration-none text-reset">
                        <span class="list-ico"><i class="bi {{ $o->merchant_id ? 'bi-bag' : 'bi-box-seam' }}"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $o->merchant?->shop_name ?? $o->order_type->label() }}</div>
                            <div class="small text-body-secondary">{{ $o->order_number }} · {{ $o->created_at->format('j M, H:i') }}</div>
                        </div>
                        <span class="st-badge {{ $o->status->badge() }} d-none d-sm-inline-flex">{{ $o->status->label() }}</span>
                        <span class="price small text-nowrap">{{ $cur }}{{ number_format((float) $o->total_amount, 2) }}</span>
                    </a>
                @empty
                    <div class="empty-state">
                        <i class="bi bi-bag"></i>No orders yet. <a href="{{ route('customer.services') }}">Start your first order</a>.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="d-card h-100">
                <div class="d-card-body pb-3">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="store-avatar" style="width:46px;height:46px;font-size:.95rem">
                            {{ collect(preg_split('/\s+/', trim($user->full_name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') }}
                        </span>
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate" style="color: var(--d-heading)">{{ $user->full_name }}</div>
                            <div class="small text-body-secondary text-truncate">{{ $user->email }}</div>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><div class="mini-stat"><div class="v">{{ number_format($user->orders_count) }}</div><div class="k">Orders</div></div></div>
                        <div class="col-6"><div class="mini-stat"><div class="v">{{ number_format($deliveredCount) }}</div><div class="k">Delivered</div></div></div>
                        <div class="col-12"><div class="mini-stat"><div class="v">{{ $cur }}{{ number_format($totalSpent, 2) }}</div><div class="k">Spent on delivered orders</div></div></div>
                    </div>
                </div>
                @foreach ([
                    ['bi-person', 'Profile & password', route('customer.profile')],
                    ['bi-geo-alt', 'Saved addresses ('.$user->addresses_count.')', route('customer.addresses.index')],
                    ['bi-headset', 'Help & support', route('support.index')],
                ] as [$icon, $label, $href])
                    <a href="{{ $href }}" class="quick-link"><i class="bi {{ $icon }}"></i>{{ $label }}<i class="bi bi-chevron-right"></i></a>
                @endforeach
            </div>
        </div>
    </div>
@endsection
