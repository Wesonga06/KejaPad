@extends('layouts.app')

@section('page-title', 'Tenant Account')

@section('content')
    @php
        $statusMeta = $summary['status'];
        $trendMeta = [
            'increasing' => ['label' => 'Increasing', 'badge' => 'danger', 'icon' => 'arrow-up-right'],
            'decreasing' => ['label' => 'Decreasing', 'badge' => 'success', 'icon' => 'arrow-down-right'],
        ][$indicators['trend']] ?? ['label' => 'Unchanged', 'badge' => 'secondary', 'icon' => 'arrow-right'];
        $activeTab = match (true) {
            $errors->hasAny(['type', 'issued_at', 'recipient', 'delivery_status', 'deadline']) || old('type') !== null => 'notices',
            $errors->any() || old('amount_paid') !== null => 'payments',
            default => 'overview',
        };
        $tabs = ['overview' => 'Overview', 'ledger' => 'Ledger', 'payments' => 'Payments', 'notices' => 'Notices'];
    @endphp

    <div class="kp-page-header">
        <div class="d-flex align-items-center gap-3">
            <div class="kp-profile-avatar flex-shrink-0" aria-hidden="true">{{ strtoupper(substr($tenant->full_name, 0, 2)) }}</div>
            <div>
                <h2 class="kp-page-title">{{ $tenant->full_name }}</h2>
                <p class="kp-page-subtitle">
                    {{ $tenant->property->name }}, Unit {{ $tenant->unit->unit_number }}
                    <span class="badge ms-1 {{ $tenant->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $tenant->is_active ? 'Active tenant' : 'Inactive' }}</span>
                    @if($tenant->is_active && $tenant->expectedMoveOutDate())
                        <br>Expected to leave on {{ $tenant->expectedMoveOutDate()->format('d M Y') }}. Monthly rent stops after {{ $tenant->expectedMoveOutDate()->format('F Y') }}.
                    @endif
                </p>
            </div>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.tenants.edit', $tenant) }}" class="btn btn-outline-secondary">Edit details</a>
            @if($tenant->is_active)
                <a href="{{ route('landlord.tenants.move.create', $tenant) }}" class="btn btn-outline-secondary">Move to another unit</a>
                <a href="{{ route('landlord.tenants.close', $tenant) }}" class="btn btn-outline-secondary">End tenancy</a>
            @endif
            <a href="#payments" class="btn btn-primary btn-arrow">Record payment <x-arrow /></a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Outstanding</p>
                <div class="kp-kpi-value {{ $summary['outstanding'] > 0 ? 'text-danger' : '' }}"><small>KES</small> {{ number_format($summary['outstanding'], 2) }}</div>
                <span class="badge bg-{{ $statusMeta['bootstrap'] }}">{{ $statusMeta['label'] }}@if($summary['max_overdue_days'] > 0), {{ $summary['max_overdue_days'] }} days overdue @endif</span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Arrears</p>
                <div class="kp-kpi-value {{ $summary['arrears'] > 0 ? 'text-danger' : '' }}"><small>KES</small> {{ number_format($summary['arrears'], 2) }}</div>
                <span class="kp-row-meta">
                    @if($summary['oldest_overdue'])
                        {{ $summary['periods_overdue'] }} {{ \Illuminate\Support\Str::plural('period', $summary['periods_overdue']) }}, oldest due {{ $summary['oldest_overdue']->format('d M Y') }}
                    @else
                        Nothing overdue
                    @endif
                </span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Total paid</p>
                <div class="kp-kpi-value"><small>KES</small> {{ number_format($summary['paid'], 2) }}</div>
                <span class="kp-row-meta">of KES {{ number_format($summary['charged'], 2) }} charged</span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card kp-kpi h-100">
                <p class="kp-kpi-label">Credit held</p>
                <div class="kp-kpi-value"><small>KES</small> {{ number_format($summary['credit'] ?? 0, 2) }}</div>
                <span class="kp-row-meta">Not yet applied to rent</span>
            </div>
        </div>
    </div>

    <div class="nav nav-pills kp-tabs mb-3" id="tenantTabs" role="tablist" aria-label="Tenant account sections">
        @foreach($tabs as $key => $label)
            <button type="button" class="nav-link {{ $activeTab === $key ? 'active' : '' }}" id="tab-{{ $key }}" role="tab"
                    data-bs-toggle="pill" data-bs-target="#{{ $key }}" aria-controls="{{ $key }}"
                    aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="tab-content">
        <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="overview" role="tabpanel" aria-labelledby="tab-overview" tabindex="0">
            <div class="row g-3 mb-3">
                <div class="col-12 col-lg-6">
                    <div class="kp-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="kp-card-title mb-0">Security Deposit</h2>
                            @if($deposit)
                                <a href="{{ route('landlord.deposits.show', $deposit) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                            @else
                                <a href="{{ route('landlord.deposits.index') }}" class="btn btn-sm btn-outline-primary">Deposits</a>
                            @endif
                        </div>
                        @if($deposit)
                        <dl class="kp-details">
                            <div class="kp-detail"><dt>Status</dt><dd><span class="badge kp-badge {{ $deposit->statusBadgeClass() }}">{{ $deposit->statusLabel() }}</span></dd></div>
                            <div class="kp-detail"><dt>Required</dt><dd>KES {{ number_format((float) $deposit->required_amount, 2) }}</dd></div>
                            <div class="kp-detail"><dt>Received</dt><dd class="text-success">KES {{ number_format((float) $deposit->received_amount, 2) }}</dd></div>
                            <div class="kp-detail"><dt>Outstanding</dt><dd class="{{ $deposit->outstanding() > 0 ? 'text-danger' : 'text-success' }}">KES {{ number_format($deposit->outstanding(), 2) }}</dd></div>
                            <div class="kp-detail"><dt>Net refundable</dt><dd>KES {{ number_format($deposit->netRefundable(), 2) }}</dd></div>
                        </dl>
                        @else
                            <p class="text-muted mb-0">
                                No security deposit on record. Generate deposit records from the
                                <a href="{{ route('landlord.deposits.index') }}">Deposits</a> page.
                            </p>
                        @endif
                    </div>
                </div>
                <div class="col-12 col-lg-6">
                    <div class="kp-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="kp-card-title mb-0">Notice to Vacate</h2>
                            <a href="{{ $activeMoveOut ? route('landlord.move-outs.show', $activeMoveOut) : route('landlord.move-outs.index') }}"
                               class="btn btn-sm btn-outline-primary">{{ $activeMoveOut ? 'Review' : 'Move-outs' }}</a>
                        </div>
                        @if($activeMoveOut)
                        <dl class="kp-details">
                            <div class="kp-detail"><dt>Status</dt><dd><span class="badge kp-badge {{ $activeMoveOut->statusBadgeClass() }}">{{ $activeMoveOut->statusLabelText() }}</span></dd></div>
                            <div class="kp-detail"><dt>Submitted</dt><dd>{{ $activeMoveOut->submitted_at?->format('d M Y') ?? '—' }}</dd></div>
                            <div class="kp-detail"><dt>Proposed move-out</dt><dd>{{ $activeMoveOut->proposed_move_out_date?->format('d M Y') ?? '—' }}</dd></div>
                            <div class="kp-detail"><dt>Earliest permitted</dt><dd>{{ $activeMoveOut->earliest_permitted_date?->format('d M Y') ?? '—' }}</dd></div>
                        </dl>
                        @else
                            <p class="text-muted mb-0">No active notice to vacate for this tenant.</p>
                        @endif
                    </div>
                </div>
            </div>
            @if($tenant->is_active || $tenant->user)
            <div class="kp-card mb-3" id="login">
                <h2 class="kp-card-title">Tenant login</h2>
                @if($tenant->user)
                    <p class="mb-0">Linked to <strong>{{ $tenant->user->name }}</strong> ({{ $tenant->user->email }}).</p>
                @elseif($tenant->invitedUser)
                    <p>Waiting for <strong>{{ $tenant->invitedUser->email }}</strong> to accept your invitation.</p>
                    <form method="POST" action="{{ route('landlord.tenants.invitation.destroy', $tenant) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Cancel invitation</button>
                    </form>
                @else
                    <p class="text-muted">
                        @if($tenant->invitation_declined_at)
                            Your last invitation was declined on {{ $tenant->invitation_declined_at->format('d M Y') }}.
                        @endif
                        No account is linked. If the tenant has registered on KejaPad, invite them by email.
                    </p>
                    <form method="POST" action="{{ route('landlord.tenants.invitation.store', $tenant) }}" class="row g-2 align-items-start">
                        @csrf
                        <div class="col-12 col-md-6">
                            <label class="visually-hidden" for="invite_email">Tenant's account email</label>
                            <input type="email" name="email" id="invite_email" required placeholder="tenant@email.com"
                                   class="form-control @error('email', 'invitation') is-invalid @enderror"
                                   value="{{ $errors->invitation->any() ? old('email') : $tenant->email }}">
                            @error('email', 'invitation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-auto"><button type="submit" class="btn btn-primary">Send invitation</button></div>
                    </form>
                @endif
            </div>
            @endif
            <div class="row g-3">
                <div class="col-12 col-xl-4">
                    <div class="kp-card h-100">
                        <h2 class="kp-card-title mb-3">Payment Behaviour <span class="text-muted fw-normal">(last 6 months)</span></h2>
                        <dl class="kp-details">
                        <div class="kp-detail"><dt>Paid this month</dt><dd>KES {{ number_format($indicators['paid_this_month'], 2) }}</dd></div>
                        <div class="kp-detail"><dt>Payments (period)</dt><dd>{{ $indicators['payments_count'] }} ({{ $indicators['payment_frequency'] }}/mo)</dd></div>
                        <div class="kp-detail"><dt>Last payment</dt><dd>{{ $indicators['last_payment_date']?->format('d M Y') ?? '—' }}</dd></div>
                        <div class="kp-detail"><dt>Balance trend</dt><dd><span class="badge bg-{{ $trendMeta['badge'] }}">
                                <i class="bi bi-{{ $trendMeta['icon'] }} me-1"></i>{{ $trendMeta['label'] }}
                            </span></dd></div>
                        <div class="kp-detail"><dt>Previous arrears</dt><dd>KES {{ number_format($indicators['previous_arrears'], 2) }}</dd></div>
                        <div class="kp-detail"><dt>Arrears recovered</dt><dd class="text-success">KES {{ number_format($indicators['arrears_recovered'], 2) }}</dd></div>
                        </dl>
                    </div>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="kp-card h-100">
                        <h2 class="kp-card-title mb-3">Contact</h2>
                        <dl class="kp-details">
                            <x-detail label="Phone"><a href="tel:{{ $tenant->phone }}">{{ $tenant->phone }}</a></x-detail>
                            <x-detail label="Email">{{ $tenant->email ?? '—' }}</x-detail>
                            <x-detail label="National ID">{{ $tenant->national_id ?? '—' }}</x-detail>
                            @foreach($tenant->transfers as $transfer)
                                <x-detail label="Moved {{ $transfer->moved_on->format('d M Y') }}">Unit {{ $transfer->fromUnit->unit_number }} to {{ $transfer->toUnit->unit_number }}</x-detail>
                            @endforeach
                            <x-detail label="Move-in date">{{ $tenant->move_in_date?->format('d M Y') ?? '—' }}</x-detail>
                        </dl>
                    </div>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="kp-card h-100">
                        <h2 class="kp-card-title mb-3">Emergency contact</h2>
                        <dl class="kp-details">
                            <x-detail label="Name">{{ $tenant->emergency_contact_name ?? '—' }}</x-detail>
                            <x-detail label="Phone">{{ $tenant->emergency_contact_phone ?? '—' }}</x-detail>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $activeTab === 'ledger' ? 'show active' : '' }}" id="ledger" role="tabpanel" aria-labelledby="tab-ledger" tabindex="0">
            <div class="kp-card">
                <h2 class="kp-card-title mb-3">Rent by period</h2>
                @if($breakdown->isEmpty())
                    <p class="text-muted mb-0">No rent periods recorded yet.</p>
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
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($breakdown as $row)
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
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <td colspan="2">Totals</td>
                                    <td class="text-end">KES {{ number_format($summary['charged'], 2) }}</td>
                                    <td class="text-end">KES {{ number_format($summary['paid'], 2) }}</td>
                                    <td class="text-end">KES {{ number_format($summary['outstanding'], 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
            @if($utilityCharges->isNotEmpty())
                <div class="kp-card mt-3">
                    <h2 class="kp-card-title mb-1">Utility charges</h2>
                    <p class="text-muted small mb-3">Not included in the rent totals above.</p>
                    @include('partials.utility-charges', ['charges' => $utilityCharges])
                </div>
            @endif
        </div>

        <div class="tab-pane fade {{ $activeTab === 'payments' ? 'show active' : '' }}" id="payments" role="tabpanel" aria-labelledby="tab-payments" tabindex="0">
            <div class="row g-3">
                <div class="col-12 col-xxl-4">
                    <div class="kp-card">
                        <h2 class="kp-card-title mb-3">Record Payment</h2>
                        <form method="POST" action="{{ route('landlord.tenants.payments.store', $tenant) }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Amount (KES)</label>
                                    <input type="number" name="amount_paid" step="0.01" min="0.01"
                                           class="form-control @error('amount_paid') is-invalid @enderror"
                                           value="{{ old('amount_paid') }}" required>
                                    @error('amount_paid')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Payment Date</label>
                                    <input type="date" name="payment_date"
                                           class="form-control @error('payment_date') is-invalid @enderror"
                                           value="{{ old('payment_date', date('Y-m-d')) }}" required>
                                    @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Method</label>
                                    <select name="method" class="form-select">
                                        @foreach(['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'bank_transfer' => 'Bank Transfer', 'cheque' => 'Cheque', 'other' => 'Other'] as $val => $label)
                                            <option value="{{ $val }}" @selected(old('method') === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Reference <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" name="reference" maxlength="50"
                                           class="form-control @error('reference') is-invalid @enderror"
                                           value="{{ old('reference') }}" placeholder="e.g. QHK1234XYZ">
                                    @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Apply To</label>
                                    <select name="policy" id="policy" class="form-select">
                                        <option value="oldest" @selected(old('policy', config('rent.allocation_policy')) === 'oldest')>Oldest outstanding rent first</option>
                                        <option value="current" @selected(old('policy') === 'current')>Current / most recent rent first</option>
                                        <option value="manual" @selected(old('policy') === 'manual')>A specific rent period</option>
                                    </select>
                                </div>
                                <div class="col-12" id="periodField" style="display:none;">
                                    <label class="form-label fw-semibold">Rent Period</label>
                                    <select name="rent_record_id" class="form-select">
                                        <option value="">— select period —</option>
                                        @foreach($breakdown as $row)
                                            @if($row->balance > 0)
                                                <option value="{{ $row->id }}" @selected((string) old('rent_record_id') === (string) $row->id)>
                                                    {{ $row->period }} — balance KES {{ number_format($row->balance, 2) }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Notes <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" name="notes" maxlength="500" class="form-control" value="{{ old('notes') }}">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-3">
                                <i class="bi bi-check-circle me-2"></i> Record Payment
                            </button>
                        </form>
                    </div>
                </div>
                <div class="col-12 col-xxl-8">
                    <div class="kp-card">
                        <h2 class="kp-card-title mb-3">Payment Transactions</h2>
                        @if($payments->isEmpty())
                            <p class="text-muted mb-0">No payments recorded yet.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table kp-stack table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th class="text-end">Amount</th>
                                            <th>Method</th>
                                            <th>Reference</th>
                                            <th>Applied To</th>
                                            <th>Reversal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($payments as $payment)
                                            <tr>
                                                <td data-label="Date">{{ $payment->payment_date?->format('d M Y') }}</td>
                                                <td data-label="Amount" class="text-end fw-semibold">KES {{ number_format($payment->amount, 2) }}</td>
                                                <td data-label="Method">{{ $payment->methodLabel() }}</td>
                                                <td data-label="Reference">
                                                    @if($payment->reference)
                                                        <span class="badge bg-light text-dark border">{{ $payment->reference }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td data-label="Applied To" class="small">
                                                    <div>
                                                        @foreach($payment->allocations as $allocation)
                                                            <div>{{ $allocation->rentRecord?->periodLabel() ?? '—' }}: <span class="text-nowrap">KES {{ number_format($allocation->amount, 2) }}</span></div>
                                                        @endforeach
                                                        @if($payment->unallocated_amount > 0)
                                                            <div class="text-warning">Unallocated: <span class="text-nowrap">KES {{ number_format($payment->unallocated_amount, 2) }}</span></div>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td data-label="Reversal">
                                                    @if($payment->reversals->isNotEmpty())
                                                        @foreach($payment->reversals as $reversal)<span class="badge bg-light text-dark">{{ ucfirst($reversal->status) }} · KES {{ number_format($reversal->amount, 2) }}</span>@endforeach
                                                    @endif
                                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('landlord.payments.reversals.create', $payment) }}">Request reversal</a>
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
        </div>

        <div class="tab-pane fade {{ $activeTab === 'notices' ? 'show active' : '' }}" id="notices" role="tabpanel" aria-labelledby="tab-notices" tabindex="0">
            <div class="row g-3">
                <div class="col-12 col-xl-4">
                    <div class="kp-card">
                        <h2 class="kp-card-title mb-3">Record Notice / Reminder</h2>
                        <form method="POST" action="{{ route('landlord.tenants.notices.store', $tenant) }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Type</label>
                                    <select name="type" class="form-select" required>
                                        @foreach([
                                            'payment_reminder' => 'Payment Reminder',
                                            'follow_up_reminder' => 'Follow-up Reminder',
                                            'escalation' => 'Escalation Notice',
                                            'formal_notice' => 'Formal Notice',
                                            'demand_letter' => 'Demand Letter',
                                            'other' => 'Other',
                                        ] as $val => $label)
                                            <option value="{{ $val }}" @selected(old('type') === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Issued At</label>
                                    <input type="date" name="issued_at" class="form-control"
                                           value="{{ old('issued_at', date('Y-m-d')) }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Recipient <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="text" name="recipient" maxlength="255" class="form-control"
                                           value="{{ old('recipient', $tenant->email ?? $tenant->phone) }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Delivery</label>
                                    <select name="delivery_status" class="form-select">
                                        @foreach(['sent' => 'Sent', 'delivered' => 'Delivered', 'acknowledged' => 'Acknowledged', 'failed' => 'Failed', 'draft' => 'Draft'] as $val => $label)
                                            <option value="{{ $val }}" @selected(old('delivery_status') === $val)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Deadline <span class="text-muted fw-normal">(optional)</span></label>
                                    <input type="date" name="deadline" class="form-control" value="{{ old('deadline') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Notes</label>
                                    <input type="text" name="notes" maxlength="2000" class="form-control" value="{{ old('notes') }}">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-3">
                                <i class="bi bi-save me-2"></i> Record Notice
                            </button>
                        </form>
                    </div>
                </div>
                <div class="col-12 col-xl-8">
                    <div class="kp-card">
                        <h2 class="kp-card-title mb-3">Notices &amp; Reminders</h2>
                        @if($notices->isEmpty())
                            <p class="text-muted mb-0">No notices recorded yet.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table kp-stack table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Issued</th>
                                            <th>Type</th>
                                            <th>Recipient</th>
                                            <th>Deadline</th>
                                            <th>Delivery</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($notices as $notice)
                                            <tr>
                                                <td data-label="Issued">{{ $notice->issued_at?->format('d M Y') }}</td>
                                                <td data-label="Type">
                                                    <span class="fw-semibold">{{ $notice->typeLabel() }}</span>
                                                    <small class="text-muted">(stage {{ $notice->stage }})</small>
                                                </td>
                                                <td data-label="Recipient">{{ $notice->recipient ?? '—' }}</td>
                                                <td data-label="Deadline">{{ $notice->deadline?->format('d M Y') ?? '—' }}</td>
                                                <td data-label="Delivery">
                                                    <span class="badge bg-{{ $notice->deliveryStatusColor() }}">{{ ucfirst($notice->delivery_status) }}</span>
                                                </td>
                                                <td data-label="Notes" style="font-size:0.82rem;">{{ $notice->notes ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const tabFor = (hash) => document.querySelector('#tenantTabs [data-bs-target="' + hash + '"]');
        const showHash = () => {
            const tab = /^#[a-z]+$/.test(location.hash) ? tabFor(location.hash) : null;
            if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
        };
        document.querySelectorAll('#tenantTabs [data-bs-toggle="pill"]').forEach((tab) => {
            tab.addEventListener('shown.bs.tab', () => history.replaceState(null, '', tab.dataset.bsTarget));
        });
        window.addEventListener('hashchange', showHash);
        showHash();

        const policy = document.getElementById('policy');
        const field = document.getElementById('periodField');
        if (!policy || !field) return;
        const sync = () => { field.style.display = policy.value === 'manual' ? '' : 'none'; };
        policy.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
