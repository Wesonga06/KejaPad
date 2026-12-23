@extends('layouts.app')

@section('page-title', 'My Dashboard')

@section('content')
    @php
        $hour = now('Africa/Nairobi')->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $isPaid = $currentRent && $currentRent->isSettled();
        $isLate = $currentRent && ! $isPaid && ($currentRent->status === 'overdue' || $currentRent->isOverdue());
        $paidPercent = $currentRent && $currentRent->amount_due > 0
            ? (int) min(100, floor($currentRent->amount_paid / $currentRent->amount_due * 100))
            : 0;
        $otherOwed = max(0, $totalOutstanding - ($currentRent ? $currentRent->outstanding() : 0));
        $trendMeta = [
            'increasing' => ['label' => 'Increasing', 'badge' => 'danger', 'icon' => 'arrow-up-right'],
            'decreasing' => ['label' => 'Decreasing', 'badge' => 'success', 'icon' => 'arrow-down-right'],
        ][$behaviour['trend']] ?? ['label' => 'Unchanged', 'badge' => 'secondary', 'icon' => 'arrow-right'];
        $shortcuts = [
            ['Report a repair', 'bi-tools', route('tenant.maintenance.create')],
            ['Payment history', 'bi-receipt', route('tenant.payments')],
            ['Announcements', 'bi-megaphone', route('tenant.announcements.index')],
            ['Property passport', 'bi-journal-text', route('tenant.passport.show')],
        ];
    @endphp

    @include('tenant.partials.invitations')

    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">{{ $greeting }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h2>
            <p class="kp-page-subtitle">{{ $tenant->property->name }} &middot; Unit {{ $tenant->unit->unit_number }}</p>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-8">
            <section class="kp-panel kp-rent h-100" aria-labelledby="rent-heading">
                @if(! $currentRent)
                    <h2 class="kp-card-title" id="rent-heading">{{ date('F Y') }} rent</h2>
                    <div class="kp-rent-amount">Not billed yet</div>
                    <p class="mb-0">
                        Your rent record for this month has not been created. Your monthly rent is
                        KES {{ number_format($tenant->unit->rent_amount, 0) }}. Contact your landlord if you want to pay now.
                    </p>
                @elseif($isPaid)
                    <h2 class="kp-card-title" id="rent-heading"><i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>Rent fully paid for {{ date('F Y') }}</h2>
                    <div class="kp-rent-amount"><small>KES</small> {{ number_format($currentRent->amount_paid, 0) }}</div>
                    <p class="mb-0">Thank you! Your payment has been received.@if($currentRent->transaction_code) Reference {{ $currentRent->transaction_code }}.@endif</p>
                @else
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <h2 class="kp-card-title" id="rent-heading">{{ $isLate ? 'Rent overdue for' : 'Rent due for' }} {{ date('F Y') }}</h2>
                        @if($isLate)<span class="kp-badge kp-badge-solid-danger">Overdue</span>@endif
                    </div>
                    <div class="kp-rent-amount"><small>KES</small> {{ number_format($currentRent->balance(), 0) }}</div>
                    <div class="kp-progress mb-2" role="img" aria-label="{{ $paidPercent }}% of this month's rent paid">
                        <span class="lime" style="width:{{ $paidPercent }}%"></span>
                    </div>
                    <p class="kp-rent-foot">
                        <span>KES {{ number_format($currentRent->amount_paid, 0) }} of {{ number_format($currentRent->amount_due, 0) }} paid</span>
                        <span>{{ $isLate ? 'Was due' : 'Due' }} {{ $currentRent->due_date->format('j F') }}</span>
                    </p>
                    <a href="{{ route('tenant.pay', $currentRent) }}" class="btn btn-gold btn-arrow">Pay via M-Pesa <x-arrow /></a>
                @endif

                @if($otherOwed > 0)
                    <a href="{{ route('tenant.payments') }}" class="kp-panel-item is-on mt-3">
                        <b class="kp-panel-count"><i class="bi bi-exclamation-lg" aria-hidden="true"></i></b>
                        <span><strong>KES {{ number_format($otherOwed, 0) }} unpaid for other months</strong>See each month and its due date</span>
                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <nav class="kp-shortcuts h-100" aria-label="Shortcuts">
                @foreach($shortcuts as [$label, $icon, $url])
                    <a href="{{ $url }}" class="kp-shortcut">
                        <i class="bi {{ $icon }}" aria-hidden="true"></i>
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    @if($utilityCharges->isNotEmpty())
        <section class="kp-card mb-3" aria-labelledby="charges-heading">
            <h2 class="kp-card-title mb-3" id="charges-heading">Billed for {{ date('F Y') }}</h2>
            <div class="kp-row">
                <div class="kp-row-main"><div class="kp-row-title">Rent</div></div>
                <span>{{ $currentRent ? 'KES '.number_format((float) $currentRent->amount_due, 2) : 'Not billed yet' }}</span>
            </div>
            @foreach($utilityCharges as $charge)
                <div class="kp-row">
                    <div class="kp-row-main">
                        <div class="kp-row-title">{{ $charge->name }}</div>
                        <div class="kp-row-meta">{{ $charge->calculationLabel() }}</div>
                    </div>
                    <span>KES {{ number_format((float) $charge->amount, 2) }}</span>
                </div>
            @endforeach
            <div class="kp-row">
                <div class="kp-row-main"><div class="kp-row-title">Total billed</div></div>
                <strong>KES {{ number_format((float) $currentRent?->amount_due + (float) $utilityCharges->sum('amount'), 2) }}</strong>
            </div>
            <p class="text-muted small mb-0 mt-2">The M-Pesa button pays rent only. Ask your landlord how to pay for utilities.</p>
        </section>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">My rent account</h2>
                    <span class="badge bg-{{ $rentStatus['status']['bootstrap'] }}">{{ $rentStatus['status']['label'] }}</span>
                </div>
                <dl class="kp-details">
                    <x-detail label="Monthly rent">KES {{ number_format($tenant->unit->rent_amount, 2) }}</x-detail>
                    <x-detail label="Total charged">KES {{ number_format($rentStatus['charged'], 2) }}</x-detail>
                    <x-detail label="Total paid" tone="success">KES {{ number_format($rentStatus['paid'], 2) }}</x-detail>
                    <x-detail label="Outstanding" :tone="$rentStatus['outstanding'] > 0 ? 'danger' : 'success'">KES {{ number_format($rentStatus['outstanding'], 2) }}</x-detail>
                    <x-detail label="Arrears" :tone="$rentStatus['arrears'] > 0 ? 'danger' : 'success'">KES {{ number_format($rentStatus['arrears'], 2) }}@if($rentStatus['max_overdue_days'] > 0) <small>({{ $rentStatus['max_overdue_days'] }} days)</small>@endif</x-detail>
                    <x-detail label="Credit balance">KES {{ number_format($rentStatus['credit'], 2) }}</x-detail>
                </dl>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Recent rent</h2>
                    <a href="{{ route('tenant.payments') }}" class="btn btn-sm btn-outline-secondary">View all</a>
                </div>
                @forelse($recentPayments as $payment)
                    <div class="kp-row">
                        <div class="kp-row-main">
                            <div class="kp-row-title">{{ $payment->monthName() }} {{ $payment->year }}</div>
                            <div class="kp-row-meta">
                                KES {{ number_format($payment->amount_paid, 0) }} of {{ number_format($payment->amount_due, 0) }}@if($payment->payment_date) &middot; {{ $payment->payment_date->format('d M Y') }}@endif
                            </div>
                        </div>
                        <span class="badge bg-{{ ['paid' => 'success', 'partial' => 'warning', 'overdue' => 'danger'][$payment->status] ?? 'secondary' }}">{{ ucfirst($payment->status) }}</span>
                    </div>
                @empty
                    <div class="kp-empty-inline">No payments recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-4">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Security deposit</h2>
                    <a href="{{ route('tenant.deposit.show') }}" class="btn btn-sm btn-outline-secondary" aria-label="View security deposit">View</a>
                </div>
                @if($deposit)
                    <dl class="kp-details">
                        <x-detail label="Status"><span class="kp-badge {{ $deposit->statusBadgeClass() }}">{{ $deposit->statusLabel() }}</span></x-detail>
                        <x-detail label="Required">KES {{ number_format((float) $deposit->required_amount, 2) }}</x-detail>
                        <x-detail label="Received" tone="success">KES {{ number_format((float) $deposit->received_amount, 2) }}</x-detail>
                        <x-detail label="Outstanding" :tone="$deposit->outstanding() > 0 ? 'danger' : 'success'">KES {{ number_format($deposit->outstanding(), 2) }}</x-detail>
                    </dl>
                @else
                    <p class="text-muted mb-0">No security deposit is on record for your tenancy.</p>
                @endif
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Payment activity</h2>
                    <span class="kp-card-subtitle">Last 6 months</span>
                </div>
                <dl class="kp-details">
                    <x-detail label="Paid this month">KES {{ number_format($behaviour['paid_this_month'], 2) }}</x-detail>
                    <x-detail label="Payments">{{ $behaviour['payments_count'] }}</x-detail>
                    <x-detail label="Last payment">{{ $behaviour['last_payment_date']?->format('d M Y') ?? '—' }}</x-detail>
                    <x-detail label="Balance trend"><span class="badge bg-{{ $trendMeta['badge'] }}"><i class="bi bi-{{ $trendMeta['icon'] }}" aria-hidden="true"></i>{{ $trendMeta['label'] }}</span></x-detail>
                </dl>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Notice to vacate</h2>
                    <a href="{{ route('tenant.move-out.index') }}" class="btn btn-sm btn-outline-secondary" aria-label="View notice to vacate">View</a>
                </div>
                @if($activeMoveOut)
                    <dl class="kp-details">
                        <x-detail label="Status"><span class="kp-badge {{ $activeMoveOut->statusBadgeClass() }}">{{ $activeMoveOut->statusLabelText() }}</span></x-detail>
                        <x-detail label="Submitted">{{ $activeMoveOut->submitted_at?->format('d M Y') ?? '—' }}</x-detail>
                        <x-detail label="Proposed move-out">{{ $activeMoveOut->proposed_move_out_date?->format('d M Y') ?? '—' }}</x-detail>
                        <x-detail label="Earliest permitted">{{ $activeMoveOut->earliest_permitted_date?->format('d M Y') ?? '—' }}</x-detail>
                    </dl>
                @else
                    <p class="text-muted mb-0">You have no active notice. Open this page if you plan to move out.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
