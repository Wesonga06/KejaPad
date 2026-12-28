@extends('layouts.app')

@section('page-title', 'Payment History')


@section('content')
    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">Payment history</h2>
            <p class="kp-page-subtitle">
                Ledger and transactions for
                {{ $tenant->property->name }} — Unit {{ $tenant->unit->unit_number }}
            </p>
        </div>
        <span class="badge rounded-pill px-3 py-2 bg-{{ $summary['status']['bootstrap'] }}">
            {{ $summary['status']['label'] }}
        </span>
    </div>

    <div class="row g-3 mb-3">
        @foreach([
            ['Outstanding', $summary['outstanding'], $summary['outstanding'] > 0 ? 'text-danger' : ''],
            ['Arrears', $summary['arrears'], $summary['arrears'] > 0 ? 'text-danger' : ''],
            ['Total paid', $summary['paid'], ''],
        ] as [$label, $amount, $tone])
            <div class="col-6 col-xl-3">
                <div class="stat-card kp-kpi h-100">
                    <p class="kp-kpi-label">{{ $label }}</p>
                    <div class="kp-kpi-value mb-0 {{ $tone }}"><small>KES</small> {{ number_format($amount, 2) }}</div>
                </div>
            </div>
        @endforeach
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Rent periods</p>
                <div class="kp-kpi-value mb-0">{{ $totalRecords }}</div>
            </div>
        </div>
    </div>

    @if($submissions->isNotEmpty())
        <div class="kp-card mb-3">
            <h2 class="kp-card-title mb-3">Payments you reported</h2>
            @foreach($submissions as $submission)
                <div class="kp-row">
                    <div class="kp-row-main">
                        <div class="kp-row-title">KES {{ number_format((float) $submission->amount, 2) }} &middot; {{ $submission->reference }}</div>
                        <div class="kp-row-meta">{{ $submission->payment_date->format('d M Y') }} to {{ $submission->paid_to }}</div>
                        @if($submission->rejection_reason)
                            <div class="kp-row-meta text-danger">Reason: {{ $submission->rejection_reason }}</div>
                        @endif
                    </div>
                    <span class="kp-badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="kp-card mb-3">
        <h2 class="kp-card-title mb-3">Rent by period</h2>
        @if($ledger->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-receipt" style="font-size:3rem; color:var(--kp-faint);"></i>
                <p class="mt-3 text-muted mb-0">No rent periods found.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kp-stack table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Period</th>
                            <th>Due Date</th>
                            <th class="text-end">Charged</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ledger as $row)
                            <tr>
                                <td data-label="Period" class="fw-semibold">{{ $row->period }}</td>
                                <td data-label="Due Date">{{ $row->due_date?->format('d M Y') ?? '—' }}</td>
                                <td data-label="Charged" class="text-end">KES {{ number_format($row->charged, 2) }}</td>
                                <td data-label="Paid" class="text-end text-success">KES {{ number_format($row->paid, 2) }}</td>
                                <td data-label="Balance" class="text-end {{ $row->balance > 0 ? 'text-danger' : 'text-success' }} fw-semibold">
                                    KES {{ number_format($row->balance, 2) }}
                                </td>
                                <td data-label="Status">
                                    <span class="badge rounded-pill
                                        @if($row->status === 'paid') bg-success
                                        @elseif($row->status === 'overdue') bg-danger
                                        @elseif($row->status === 'partial') bg-warning text-dark
                                        @else bg-secondary
                                        @endif">
                                        {{ ucfirst($row->status) }}
                                        @if($row->is_overdue && $row->days_overdue > 0)
                                            ({{ $row->days_overdue }}d)
                                        @endif
                                    </span>
                                </td>
                                <td data-label="Action" class="text-end">
                                    @if($row->balance > 0)
                                        <a href="{{ route('tenant.pay', $row->record) }}"
                                           class="btn btn-sm btn-primary" style="white-space:nowrap;">
                                            Pay
                                        </a>
                                    @else
                                        <span class="text-success" style="font-size:0.82rem;">
                                            <i class="bi bi-check-circle-fill me-1"></i> Paid
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if($utilityCharges->isNotEmpty())
        <div class="kp-card mb-3">
            <h2 class="kp-card-title mb-1">Utility charges</h2>
            <p class="text-muted small mb-3">Billed separately from the rent totals above. Ask your landlord how to pay for them.</p>
            @include('partials.utility-charges', ['charges' => $utilityCharges])
            @if($utilityCharges->hasPages())
                <div class="mt-3">{{ $utilityCharges->links() }}</div>
            @endif
        </div>
    @endif
    <div class="kp-card">
        <h2 class="kp-card-title mb-3">Transactions</h2>
        @if($payments->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-receipt" style="font-size:3rem; color:var(--kp-faint);"></i>
                <p class="mt-3 text-muted">No individual payments recorded yet.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kp-stack table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th class="text-end">Amount</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Applied To</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $index => $payment)
                            <tr>
                                <td data-label="#">{{ $payments->firstItem() + $index }}</td>
                                <td data-label="Date">{{ $payment->payment_date?->format('d M Y') }}</td>
                                <td data-label="Amount" class="text-end fw-semibold">KES {{ number_format($payment->amount, 2) }}</td>
                                <td data-label="Method">{{ $payment->methodLabel() }}</td>
                                <td data-label="Reference">
                                    @if($payment->reference)
                                        <span class="badge bg-light text-dark border" style="font-size:0.78rem;">
                                            {{ $payment->reference }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td data-label="Applied To" class="small"><div class="text-nowrap">
                                    @forelse($payment->allocations as $allocation)
                                        <div>{{ $allocation->rentRecord?->periodLabel() ?? '—' }}: KES {{ number_format($allocation->amount, 2) }}</div>
                                    @empty
                                        <span class="text-muted">Unallocated credit</span>
                                    @endforelse
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($payments->hasPages())
        <div class="mt-3">
            {{ $payments->links() }}
        </div>
    @endif
@endsection
