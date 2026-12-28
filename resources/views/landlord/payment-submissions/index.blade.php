@extends('layouts.app')

@section('page-title', 'Payments to Confirm')

@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Payments to confirm</h1>
            <p class="kp-page-subtitle">Payments your tenants say they made to you.</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.payment-accounts.index') }}" class="btn btn-outline-primary">How you get paid</a>
        </div>
    </div>

    <div class="alert alert-warning">
        <strong>Check your own M-Pesa or bank account before confirming.</strong>
        KejaPad cannot check these codes, and screenshots or forwarded messages can be faked.
    </div>

    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Payment status">
        @foreach(['pending' => 'Waiting', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected'] as $value => $label)
            <a class="btn btn-sm {{ $status === $value ? 'btn-primary' : 'btn-outline-secondary' }}" @if($status === $value) aria-current="page" @endif
               href="{{ route('landlord.payment-submissions.index', ['status' => $value]) }}">{{ $label }} ({{ $counts[$value] ?? 0 }})</a>
        @endforeach
    </nav>

    <div class="kp-card">
        @if($submissions->isEmpty())
            <div class="kp-empty">
                <i class="bi bi-check2-square" aria-hidden="true"></i>
                <p class="mb-0">{{ $status === 'pending' ? 'Nothing is waiting for you.' : 'No '.$status.' payments.' }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kp-stack align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Tenant</th><th>Rent for</th><th>Amount</th><th>Code</th><th>Paid to</th><th>Date paid</th><th>{{ $status === 'pending' ? 'Action' : 'Result' }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach($submissions as $submission)
                            <tr>
                                <td data-label="Tenant">
                                    <a href="{{ route('landlord.tenants.show', $submission->tenant) }}" class="fw-semibold">{{ $submission->tenant->full_name }}</a>
                                    <div class="text-muted small">{{ $submission->tenant->property->name }}, Unit {{ $submission->tenant->unit->unit_number }}</div>
                                </td>
                                <td data-label="Rent for">{{ $submission->rentRecord->periodLabel() }}</td>
                                <td data-label="Amount" class="fw-semibold">KES {{ number_format((float) $submission->amount, 2) }}</td>
                                <td data-label="Code"><code>{{ $submission->reference }}</code></td>
                                <td data-label="Paid to">{{ $submission->paid_to }}</td>
                                <td data-label="Date paid">{{ $submission->payment_date->format('d M Y') }}</td>
                                <td data-label="{{ $status === 'pending' ? 'Action' : 'Result' }}">
                                    @if($submission->isPending())
                                        <form method="POST" action="{{ route('landlord.payment-submissions.confirm', $submission) }}" class="mb-2"
                                              onsubmit="return confirm('Have you seen this money in your own account?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Confirm</button>
                                        </form>
                                        <details>
                                            <summary class="small">Reject</summary>
                                            <form method="POST" action="{{ route('landlord.payment-submissions.reject', $submission) }}" class="mt-2">
                                                @csrf
                                                <label class="form-label small" for="reason-{{ $submission->id }}">Reason for the tenant</label>
                                                <input type="text" name="rejection_reason" id="reason-{{ $submission->id }}" maxlength="500" required class="form-control form-control-sm mb-2">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Reject payment</button>
                                            </form>
                                        </details>
                                    @else
                                        <span class="kp-badge {{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
                                        <div class="text-muted small">{{ $submission->rejection_reason ?? $submission->reviewed_at?->format('d M Y') }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($submissions->hasPages())
                <div class="mt-3">{{ $submissions->links() }}</div>
            @endif
        @endif
    </div>
@endsection
