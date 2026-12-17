@extends('layouts.dashboard')

@section('title', 'Dashboard')

@php
    $cur = config('mdms.currency.symbol');
    $firstName = \Illuminate\Support\Str::before(trim($user->full_name), ' ') ?: $user->full_name;
    $pendingTotal = $kpis['pendingDrivers'] + $kpis['pendingMerchants'];
    $hasRevenue = array_sum($revenue['revenue']) + array_sum($revenue['fees']) > 0;
@endphp

@section('content')
    {{-- ================= Header ================= --}}
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
            <div class="page-eyebrow">{{ config('mdms.brand.name') }} Courier &amp; Delivery · {{ config('mdms.market.city') }}</div>
            <h1 class="page-title">Welcome back, {{ $firstName }}</h1>
            <p class="page-sub">Food, shopping, parcels and pickups. Operations, partners and revenue at a glance.</p>
        </div>
        <div class="d-flex gap-2">
            <span class="chip chip-accent"><i class="bi bi-shield-check"></i> {{ $user->role->label() }}</span>
            <span class="chip"><i class="bi bi-calendar3"></i> {{ now()->format('D, j M Y') }}</span>
        </div>
    </div>

    @if ($pendingTotal > 0)
        <div class="info-strip attention mb-4" role="status">
            <i class="bi bi-hourglass-split"></i>
            <span><strong>{{ $pendingTotal }} registration{{ $pendingTotal === 1 ? '' : 's' }} waiting for review:</strong>
                {{ $kpis['pendingDrivers'] }} driver{{ $kpis['pendingDrivers'] === 1 ? '' : 's' }},
                {{ $kpis['pendingMerchants'] }} merchant{{ $kpis['pendingMerchants'] === 1 ? '' : 's' }}.
                <a href="{{ route('admin.drivers.index', ['status' => 'pending']) }}">Review drivers</a> ·
                <a href="{{ route('admin.merchants.index', ['status' => 'pending']) }}">Review merchants</a></span>
        </div>
    @else
        <div class="info-strip mb-4">
            <i class="bi bi-database-check"></i>
            <span><strong>Live data.</strong> Every figure below is read from the database as of {{ now()->format('H:i') }}.</span>
        </div>
    @endif

    {{-- ================= KPI tiles ================= --}}
    @foreach (['drivers', 'business'] as $group)
        <div class="row g-3 mb-3">
            @foreach ($kpis[$group] as $k)
                <div class="col-sm-6 col-xl-3">
                    <div class="d-card kpi">
                        <div class="kpi-top">
                            <span class="kpi-name">{{ $k['label'] }}</span>
                            <span class="kpi-ico"><i class="bi {{ $k['icon'] }}"></i></span>
                        </div>
                        <div class="kpi-num">
                            @if (! empty($k['money']))
                                {{ $cur }}{{ number_format($k['value'], 2) }}
                            @else
                                {{ number_format($k['value']) }}
                            @endif
                        </div>
                        @if (array_key_exists('trend', $k))
                            <div class="kpi-trend">
                                @if ($k['trend'] === null)
                                    <span class="flat">0%</span> {{ $k['trendLabel'] }}
                                @elseif ($k['trend']['percent'] === null)
                                    <span class="up"><i class="bi bi-arrow-up-right"></i> New</span> {{ $k['trendLabel'] }}
                                @else
                                    @php($d = $k['trend']['direction'])
                                    <span class="{{ $d }}">
                                        <i class="bi {{ $d === 'up' ? 'bi-arrow-up-right' : ($d === 'down' ? 'bi-arrow-down-right' : 'bi-arrow-right') }}"></i>
                                        {{ $d === 'down' ? '−' : ($d === 'up' ? '+' : '') }}{{ $k['trend']['percent'] }}%
                                    </span>
                                    {{ $k['trendLabel'] }}
                                @endif
                            </div>
                        @endif
                        <div class="kpi-note">{{ $k['note'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach

    {{-- ================= Revenue chart + driver status ================= --}}
    <div class="row g-3 mb-3 mt-1">
        <div class="col-xl-8">
            <div class="d-card h-100">
                <div class="d-card-head">
                    <div>
                        <h2 class="d-card-title">Revenue &amp; delivery fees</h2>
                        <p class="d-card-sub">Last 12 months, {{ config('mdms.currency.code') }}</p>
                    </div>
                    <div class="btn-group view-toggle ms-auto" role="group" aria-label="Chart or table view">
                        <button type="button" class="btn btn-sm active" data-view="chart" aria-pressed="true" title="Chart view">
                            <i class="bi bi-graph-up"></i><span class="visually-hidden">Chart</span>
                        </button>
                        <button type="button" class="btn btn-sm" data-view="table" aria-pressed="false" title="Table view">
                            <i class="bi bi-table"></i><span class="visually-hidden">Table</span>
                        </button>
                    </div>
                </div>

                <div id="revenueChartView">
                    <div class="chart-legend mt-2" aria-hidden="true">
                        <span><span class="sw" style="background: var(--chart-1)"></span>Revenue (paid)</span>
                        <span><span class="sw" style="background: var(--chart-2)"></span>Delivery fees</span>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="revenueChart" role="img"
                                aria-label="Line chart of paid revenue and delivery fees for the last 12 months. Use the table view for exact values."></canvas>
                        @unless ($hasRevenue)
                            <div class="chart-empty"><span><i class="bi bi-info-circle me-1"></i>No paid orders in the last 12 months yet</span></div>
                        @endunless
                    </div>
                </div>

                <div id="revenueTableView" class="table-responsive" hidden>
                    <table class="table d-table">
                        <thead><tr><th>Month</th><th class="num">Revenue (paid)</th><th class="num">Delivery fees</th></tr></thead>
                        <tbody>
                        @foreach ($revenue['months'] as $i => $month)
                            <tr>
                                <td>{{ $month }}</td>
                                <td class="num">{{ $cur }}{{ number_format($revenue['revenue'][$i], 2) }}</td>
                                <td class="num">{{ $cur }}{{ number_format($revenue['fees'][$i], 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="d-card h-100">
                <div class="d-card-head">
                    <div>
                        <h2 class="d-card-title">Driver status</h2>
                        <p class="d-card-sub">{{ $kpis['driverStatus']['total'] }} verified driver{{ $kpis['driverStatus']['total'] === 1 ? '' : 's' }} tracked</p>
                    </div>
                </div>
                <div class="d-card-body">
                    @foreach ($kpis['driverStatus']['rows'] as $row)
                        @php($pct = $kpis['driverStatus']['total'] ? round($row['value'] / $kpis['driverStatus']['total'] * 100) : 0)
                        <div class="status-row">
                            <div class="d-flex justify-content-between align-items-baseline">
                                <span class="lbl">{{ $row['label'] }}</span>
                                <span class="val">{{ $row['value'] }} · {{ $pct }}%</span>
                            </div>
                            <div class="status-track" role="progressbar" aria-label="{{ $row['label'] }}"
                                 aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="status-fill {{ $row['tone'] }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach

                    @if ($kpis['driverStatus']['total'] === 0)
                        <p class="small text-body-secondary mt-4 mb-0">
                            <i class="bi bi-info-circle me-1"></i>No verified drivers yet. Bars fill in as drivers are approved and go online.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ================= Recent orders + pending registrations ================= --}}
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="d-card h-100">
                <div class="d-card-head pb-2">
                    <div>
                        <h2 class="d-card-title">Recent orders</h2>
                        <p class="d-card-sub">Latest orders across all services</p>
                    </div>
                </div>
                @if ($recentOrders->isEmpty())
                    <div class="empty-state"><i class="bi bi-receipt"></i>No orders yet. They appear here as soon as customers start ordering.</div>
                @else
                    <div class="table-responsive">
                        <table class="table d-table">
                            <thead>
                            <tr><th>Order</th><th>Customer</th><th>Service</th><th>Status</th><th class="num">Total</th></tr>
                            </thead>
                            <tbody>
                            @foreach ($recentOrders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold d-block">{{ $order->order_number }}</a>
                                        <div class="small text-body-secondary">{{ $order->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td>{{ $order->customer?->full_name ?? '—' }}</td>
                                    <td>
                                        {{ $order->order_type->label() }}
                                        @if ($order->merchant)
                                            <div class="small text-body-secondary">{{ $order->merchant->shop_name }}</div>
                                        @endif
                                    </td>
                                    <td><span class="st-badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                                    <td class="num fw-semibold">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="d-card h-100">
                <div class="d-card-head pb-2">
                    <div>
                        <h2 class="d-card-title">Pending registrations</h2>
                        <p class="d-card-sub">Drivers and merchants awaiting review</p>
                    </div>
                </div>
                @forelse ($pending as $p)
                    <div class="list-row">
                        <span class="list-ico"><i class="bi {{ $p['icon'] }}"></i></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-truncate">{{ $p['name'] }}</div>
                            <div class="small text-body-secondary text-truncate">{{ $p['type'] }} · {{ $p['detail'] }}</div>
                        </div>
                        <span class="small text-body-tertiary text-nowrap">{{ $p['at']?->diffForHumans(short: true) }}</span>
                    </div>
                @empty
                    <div class="empty-state"><i class="bi bi-check2-all"></i>Nothing waiting for review.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var data = @json($revenue);
            var currency = @json($cur);
            var css = function (name) { return getComputedStyle(document.documentElement).getPropertyValue(name).trim(); };
            var money = function (v) { return currency + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

            // Vertical crosshair at the hovered month.
            var crosshair = {
                id: 'crosshair',
                afterDraw: function (chart) {
                    var active = chart.tooltip && chart.tooltip.getActiveElements();
                    if (!active || !active.length) return;
                    var x = active[0].element.x, area = chart.chartArea, ctx = chart.ctx;
                    ctx.save();
                    ctx.beginPath();
                    ctx.moveTo(x, area.top);
                    ctx.lineTo(x, area.bottom);
                    ctx.lineWidth = 1;
                    ctx.strokeStyle = css('--chart-axis');
                    ctx.globalAlpha = .45;
                    ctx.stroke();
                    ctx.restore();
                }
            };

            var chart;
            function build() {
                if (chart) chart.destroy();
                var c1 = css('--chart-1'), c2 = css('--chart-2'), grid = css('--chart-grid'), axis = css('--chart-axis'), surface = css('--d-surface');
                chart = new Chart(document.getElementById('revenueChart'), {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [
                            { label: 'Revenue (paid)', data: data.revenue, borderColor: c1, backgroundColor: c1 + '1f', fill: true },
                            { label: 'Delivery fees', data: data.fees, borderColor: c2, backgroundColor: c2, fill: false }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        elements: {
                            line: { borderWidth: 2, tension: .35 },
                            point: { radius: 0, hoverRadius: 5, hitRadius: 12, hoverBorderWidth: 2, hoverBorderColor: surface }
                        },
                        scales: {
                            x: { grid: { display: false }, border: { color: grid }, ticks: { color: axis, font: { family: 'Poppins', size: 11 } } },
                            y: {
                                beginAtZero: true, suggestedMax: 10,
                                grid: { color: grid }, border: { display: false },
                                ticks: { color: axis, font: { family: 'Poppins', size: 11 }, maxTicksLimit: 5, callback: function (v) { return currency + v; } }
                            }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: surface, titleColor: css('--d-text'), bodyColor: css('--d-text'),
                                borderColor: css('--d-border'), borderWidth: 1, padding: 10, boxPadding: 4, usePointStyle: true,
                                titleFont: { family: 'Poppins', weight: '600' }, bodyFont: { family: 'Poppins' },
                                callbacks: {
                                    title: function (items) { return data.months[items[0].dataIndex]; },
                                    label: function (item) { return ' ' + item.dataset.label + ': ' + money(item.parsed.y); }
                                }
                            }
                        }
                    },
                    plugins: [crosshair]
                });
            }

            if (window.Chart) {
                build();
                document.addEventListener('mdms:themechange', build);
            }

            // Chart / table toggle.
            var chartView = document.getElementById('revenueChartView');
            var tableView = document.getElementById('revenueTableView');
            document.querySelectorAll('.view-toggle [data-view]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var table = btn.dataset.view === 'table';
                    chartView.hidden = table;
                    tableView.hidden = !table;
                    document.querySelectorAll('.view-toggle [data-view]').forEach(function (b) {
                        var on = b === btn;
                        b.classList.toggle('active', on);
                        b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    });
                });
            });
        })();
    </script>
@endpush
