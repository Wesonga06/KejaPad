@extends('layouts.app')

@section('page-title', 'Dashboard')

@section('content')
    @php
        $hour = now('Africa/Nairobi')->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $figures = [
            [$totalUsers, 'All users'],
            [$totalLandlords, 'Landlords'],
            [$totalCaretakers, 'Caretakers'],
            [$totalTenants, 'Tenants'],
        ];
        $links = [
            ['Payment settings', 'M-Pesa keys and callback', 'bi-credit-card', route('super_admin.payments.index')],
            ['Payment reversals', 'Approve or reject requests', 'bi-arrow-counterclockwise', route('super_admin.payment-reversals.index')],
            ['System reports', 'Usage across KejaPad', 'bi-bar-chart', route('super_admin.reports.index')],
        ];
        $roleBadges = ['super_admin' => 'danger', 'landlord' => 'primary', 'caretaker' => 'success'];
    @endphp

    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">{{ $greeting }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h2>
            <p class="kp-page-subtitle">{{ now('Africa/Nairobi')->format('l, j F') }}</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('super_admin.users.create') }}" class="btn btn-primary btn-arrow">Add user <x-arrow /></a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach($figures as [$count, $label])
            <div class="col-6 col-xl-3">
                <div class="stat-card kp-kpi h-100">
                    <p class="kp-kpi-label">{{ $label }}</p>
                    <div class="kp-kpi-value mb-0" data-count="{{ $count }}">{{ number_format($count) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Newest users</h2>
                    <a href="{{ route('super_admin.users.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
                </div>
                @foreach($recentUsers as $user)
                    <div class="kp-row">
                        <div class="kp-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
                        <div class="kp-row-main">
                            <a href="{{ route('super_admin.users.show', $user) }}" class="kp-row-title">{{ $user->name }}</a>
                            <div class="kp-row-meta text-truncate">{{ $user->email }} &middot; {{ $user->created_at->format('d M Y') }}</div>
                        </div>
                        @if(! $user->is_active)<span class="badge bg-secondary">Inactive</span>@endif
                        <span class="badge bg-{{ $roleBadges[$user->role] ?? 'info' }}">{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="kp-panel h-100">
                <h2 class="kp-card-title mb-3">Run the platform</h2>
                <a href="{{ route('super_admin.landlord-applications.index') }}" class="kp-panel-item {{ $pendingLandlords > 0 ? 'is-on' : '' }}">
                    <b class="kp-panel-count">{{ $pendingLandlords }}</b>
                    <span><strong>Landlord applications</strong>{{ $pendingLandlords > 0 ? 'Awaiting review' : 'None awaiting review' }}</span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
                @foreach($links as [$title, $detail, $icon, $url])
                    <a href="{{ $url }}" class="kp-panel-item">
                        <b class="kp-panel-count"><i class="bi {{ $icon }}" aria-hidden="true"></i></b>
                        <span><strong>{{ $title }}</strong>{{ $detail }}</span>
                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endsection
