@extends('layouts.app')

@section('page-title', 'My Dashboard')

@section('content')
    @include('tenant.partials.invitations')

    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">Your tenancy has ended</h2>
            <p class="kp-page-subtitle">
                {{ $tenant->property->name }}, Unit {{ $tenant->unit->unit_number }}@if($tenant->move_out_date), moved out {{ $tenant->move_out_date->format('d M Y') }}@endif
            </p>
        </div>
    </div>

    <p class="text-muted">Your records stay available here. To rent another unit, ask the landlord to invite <strong>{{ auth()->user()->email }}</strong>.</p>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Rent account</h2>
                    <a href="{{ route('tenant.payments') }}" class="btn btn-sm btn-outline-secondary">Payment history</a>
                </div>
                <dl class="kp-details">
                    <x-detail label="Total charged">KES {{ number_format($rentStatus['charged'], 2) }}</x-detail>
                    <x-detail label="Total paid" tone="success">KES {{ number_format($rentStatus['paid'], 2) }}</x-detail>
                    <x-detail label="Still owed" :tone="$rentStatus['outstanding'] > 0 ? 'danger' : 'success'">KES {{ number_format($rentStatus['outstanding'], 2) }}</x-detail>
                    <x-detail label="Credit balance">KES {{ number_format($rentStatus['credit'], 2) }}</x-detail>
                </dl>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Security deposit</h2>
                    @if($deposit)
                        <a href="{{ route('tenant.deposit.show') }}" class="btn btn-sm btn-outline-secondary">View deposit</a>
                    @endif
                </div>
                @if($deposit)
                    <dl class="kp-details">
                        <x-detail label="Status"><span class="kp-badge {{ $deposit->statusBadgeClass() }}">{{ $deposit->statusLabel() }}</span></x-detail>
                        <x-detail label="Received">KES {{ number_format((float) $deposit->received_amount, 2) }}</x-detail>
                    </dl>
                @else
                    <p class="text-muted mb-0">No security deposit is on record for this tenancy.</p>
                @endif
            </div>
        </div>
        <div class="col-12">
            <nav class="kp-card d-flex flex-wrap gap-2" aria-label="Tenancy records">
                <a href="{{ route('tenant.passport.show') }}" class="btn btn-outline-secondary">Inspections and documents</a>
                <a href="{{ route('tenant.move-out.index') }}" class="btn btn-outline-secondary">Notice to vacate</a>
                <a href="{{ route('tenant.maintenance.index') }}" class="btn btn-outline-secondary">Repair requests</a>
            </nav>
        </div>
    </div>
@endsection
