@extends('layouts.app')

@section('page-title', 'Dashboard')

@section('content')
    @php
        $hour = now('Africa/Nairobi')->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $litTicks = (int) round(min($collectionRate, 100) / 100 * 60);
        $attention = [
            [$statusCounts['red'] + $statusCounts['orange'] + $statusCounts['yellow'], 'Tenants behind on rent', 'KES '.number_format($arrearsTotal, 0).' in arrears', route('landlord.arrears.index')],
            [$alertSummary['critical'], 'Critical warnings', $alertSummary['open'].' open in total', route('landlord.alerts.index')],
            [$accountability['awaiting_verification'], 'Repairs to verify', $accountability['unassigned'].' still unassigned', route('landlord.maintenance.index')],
            [$turnoverSummary['tasks_overdue'], 'Overdue turnover tasks', $turnoverSummary['in_progress'].' turnovers in progress', route('landlord.turnovers.index')],
        ];
    @endphp

    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">{{ $greeting }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h2>
            <p class="kp-page-subtitle">
                {{ now('Africa/Nairobi')->format('l, j F') }} &middot; {{ $totalProperties }} {{ \Illuminate\Support\Str::plural('property', $totalProperties) }}
            </p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.rent.index') }}" class="btn btn-outline-secondary">Manage rent</a>
            <a href="{{ route('landlord.properties.create') }}" class="btn btn-primary btn-arrow">Add property <x-arrow /></a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Collected this month</p>
                <div class="kp-kpi-value"><small class="fs-6 text-muted">KES</small> <span data-count="{{ round($totalCollected) }}">{{ number_format($totalCollected, 0) }}</span></div>
                <span class="kp-row-meta">of KES {{ number_format($totalExpected, 0) }} expected</span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Total arrears</p>
                <div class="kp-kpi-value {{ $arrearsTotal > 0 ? 'text-danger' : '' }}"><small class="fs-6 text-muted">KES</small> <span data-count="{{ round($arrearsTotal) }}">{{ number_format($arrearsTotal, 0) }}</span></div>
                <a href="{{ route('landlord.arrears.index') }}" class="kp-row-meta">Review arrears <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Occupancy</p>
                <div class="kp-kpi-value"><span data-count="{{ $occupancyRate }}">{{ $occupancyRate }}</span>%</div>
                <div class="kp-progress mb-2"><span class="lime" style="width:{{ $occupancyRate }}%"></span></div>
                <span class="kp-row-meta">{{ $occupiedUnits }} of {{ $totalUnits }} units, {{ $vacantUnits }} vacant</span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Active tenants</p>
                <div class="kp-kpi-value" data-count="{{ $totalTenants }}">{{ number_format($totalTenants) }}</div>
                <a href="{{ route('landlord.tenants.index') }}" class="kp-row-meta">See all tenants <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-8">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <div>
                        <h2 class="kp-card-title">Rent collection</h2>
                        <p class="kp-card-subtitle">{{ date('F Y') }}</p>
                    </div>
                    <span class="badge {{ $collectionRate >= 80 ? 'kp-badge-success' : ($collectionRate >= 50 ? 'kp-badge-warning' : 'kp-badge-danger') }}">
                        {{ $collectionRate }}% collected
                    </span>
                </div>

                <div class="kp-ruler mb-4" role="img" aria-label="{{ $collectionRate }}% of this month's rent collected">
                    @for($i = 1; $i <= 60; $i++)
                        <span class="{{ $i < $litTicks ? 'on' : ($i === $litTicks ? 'tip' : '') }}" style="--i:{{ $i }}"></span>
                    @endfor
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-4">
                        <div class="kp-kpi-label">Expected</div>
                        <div class="fs-5 fw-semibold text-dark">KES {{ number_format($totalExpected, 0) }}</div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="kp-kpi-label">Collected</div>
                        <div class="fs-5 fw-semibold text-success">KES {{ number_format($totalCollected, 0) }}</div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="kp-kpi-label">Outstanding</div>
                        <div class="fs-5 fw-semibold text-danger">KES {{ number_format($totalOutstanding, 0) }}</div>
                    </div>
                </div>

                <h3 class="kp-section-title">Arrears Overview</h3>
                <div class="kp-metrics">
                    <x-metric :value="$statusCounts['green']" label="Up to date" tone="success" />
                    <x-metric :value="$statusCounts['red']" label="Overdue" tone="danger" />
                    <x-metric :value="$statusCounts['orange']" label="Escalated" tone="warning" />
                    <x-metric :value="$statusCounts['yellow']" label="Further action" tone="warning" />
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="kp-panel h-100">
                <h2 class="kp-card-title mb-3">Needs your attention</h2>
                @foreach($attention as [$count, $title, $detail, $url])
                    <a href="{{ $url }}" class="kp-panel-item {{ $count > 0 ? 'is-on' : '' }}">
                        <b class="kp-panel-count">{{ $count }}</b>
                        <span><strong>{{ $title }}</strong>{{ $detail }}</span>
                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Recent payments</h2>
                    <a href="{{ route('landlord.rent.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
                </div>
                @forelse($recentPayments as $payment)
                    <div class="kp-row">
                        <div class="kp-kpi-icon"><i class="bi bi-arrow-down-left" aria-hidden="true"></i></div>
                        <div class="kp-row-main">
                            <div class="kp-row-title">{{ $payment->tenant->full_name ?? 'Tenant' }}</div>
                            <div class="kp-row-meta">
                                {{ $payment->methodLabel() }} &middot;
                                {{ $payment->payment_date?->format('d M Y') ?? $payment->created_at->format('d M Y') }}
                            </div>
                        </div>
                        <div class="kp-row-amount">+{{ number_format($payment->amount, 0) }}</div>
                    </div>
                @empty
                    <div class="kp-empty-inline">Payments will show here once rent comes in.</div>
                @endforelse
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Recent tenants</h2>
                    <a href="{{ route('landlord.tenants.create') }}" class="btn btn-sm btn-outline-secondary">Add tenant</a>
                </div>
                @forelse($recentTenants as $tenant)
                    <div class="kp-row">
                        <div class="kp-avatar">{{ strtoupper(substr($tenant->full_name, 0, 2)) }}</div>
                        <div class="kp-row-main">
                            <div class="kp-row-title">{{ $tenant->full_name }}</div>
                            <div class="kp-row-meta">{{ $tenant->property->name }} &middot; {{ $tenant->unit->unit_number }}</div>
                        </div>
                        <a href="{{ route('landlord.tenants.show', $tenant) }}" class="btn btn-sm btn-outline-primary" aria-label="View {{ $tenant->full_name }}">View</a>
                    </div>
                @empty
                    <div class="kp-empty-inline">No tenants yet. Add a property and unit first.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <div>
                        <h2 class="kp-card-title">Turnovers</h2>
                        <p class="kp-card-subtitle">Units moving between tenancies</p>
                    </div>
                    <a href="{{ route('landlord.turnovers.index') }}" class="btn btn-sm btn-outline-secondary">Open turnovers</a>
                </div>
                <div class="kp-metrics mb-2">
                    <x-metric :value="$turnoverSummary['in_progress']" label="In progress" />
                    <x-metric :value="$turnoverSummary['tasks_overdue']" label="Overdue tasks" tone="danger" />
                    <x-metric :value="$turnoverSummary['repairs_awaiting_verification']" label="To verify" tone="warning" />
                    <x-metric :value="$turnoverSummary['ready']" label="Ready to let" tone="success" />
                </div>
                @forelse($activeTurnovers as $turnover)
                    <div class="kp-row">
                        <div class="kp-row-main">
                            <div class="kp-row-title">{{ $turnover->property->name ?? '—' }} &middot; {{ $turnover->unit->unit_number ?? '—' }}</div>
                            <div class="kp-row-meta">Outgoing: {{ $turnover->outgoingTenant->full_name ?? '—' }}</div>
                        </div>
                        <span class="kp-badge {{ $turnover->statusBadgeClass() }}">{{ $turnover->statusLabel() }}</span>
                        <a href="{{ route('landlord.turnovers.show', $turnover) }}" class="btn btn-sm btn-outline-primary">View</a>
                    </div>
                @empty
                    <div class="kp-empty-inline">No turnovers in progress.</div>
                @endforelse
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <div>
                        <h2 class="kp-card-title">Early warnings</h2>
                        <p class="kp-card-subtitle">Conditions that may need your attention</p>
                    </div>
                    <a href="{{ route('landlord.alerts.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
                </div>
                <div class="kp-metrics mb-2">
                    <x-metric :value="$alertSummary['open']" label="Open" />
                    <x-metric :value="$alertSummary['critical']" label="Critical" tone="danger" />
                    <x-metric :value="$alertSummary['warning']" label="Need attention" tone="warning" />
                </div>
                @forelse($recentAlerts as $alert)
                    <div class="kp-row">
                        <div class="kp-row-main">
                            <div class="kp-row-title">{{ $alert->title }}</div>
                            <div class="kp-row-meta">{{ $alert->property->name ?? '—' }}@if($alert->unit) &middot; Unit {{ $alert->unit->unit_number }}@endif</div>
                        </div>
                        <span class="kp-badge {{ $alert->severityBadgeClass() }}">{{ $alert->severityLabel() }}</span>
                        <a href="{{ route('landlord.alerts.show', $alert) }}" class="btn btn-sm btn-outline-primary">View</a>
                    </div>
                @empty
                    <div class="kp-empty-inline">No warnings right now.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="kp-card">
        <div class="kp-card-header">
            <div>
                <h2 class="kp-card-title">Caretaker accountability</h2>
                <p class="kp-card-subtitle">Work quality and task follow-through</p>
            </div>
            <a href="{{ route('landlord.caretakers.index') }}" class="btn btn-sm btn-outline-secondary">View caretakers</a>
        </div>
        <div class="kp-metrics mb-3">
            <x-metric :value="$accountability['overdue']" label="Overdue tasks" tone="danger" />
            <x-metric :value="$accountability['escalated']" label="Escalated" tone="danger" />
            <x-metric :value="$accountability['awaiting_verification']" label="Awaiting verification" tone="warning" />
            <x-metric :value="$accountability['unassigned']" label="Unassigned" />
            <x-metric :value="$accountability['returned_for_rework']" label="Returned for rework" tone="warning" />
        </div>
        <p class="kp-row-meta mb-0">
            These are neutral, evidence-based operational signals. They are never
            used to automatically rank, penalise, suspend or dismiss a caretaker.
        </p>
    </div>
@endsection
