@extends('layouts.app')

@section('page-title', 'Payment Status')

@section('content')
    @php
        $state = in_array($payment->status, ['confirmed', 'failed'], true) ? $payment->status : 'pending';
    @endphp

    <div class="kp-card kp-state" id="statusCard" data-state="{{ $state }}" aria-live="polite">
        <div class="kp-state-view" data-view="pending">
            <div class="kp-state-icon is-waiting"><i class="bi bi-phone" aria-hidden="true"></i></div>
            <h2>Check your phone</h2>
            <p>
                We sent an M-Pesa prompt for <strong>KES {{ number_format($payment->amount, 2) }}</strong> to
                <strong>{{ $payment->phone_number }}</strong>. Enter your PIN to finish paying for
                {{ $rent->monthName() }} {{ $rent->year }}.
            </p>
            <p class="kp-row-meta" id="waitNote">
                <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Waiting for M-Pesa to confirm
            </p>
            <p class="kp-row-meta" id="slowNote" hidden>Still no answer from M-Pesa. If you entered your PIN, check again shortly before paying a second time.</p>
            <div class="kp-state-actions">
                <a href="{{ route('tenant.payment.pending', $rent) }}" class="btn btn-primary" id="checkAgain" hidden>Check again</a>
                <a href="{{ route('tenant.dashboard') }}" class="btn btn-outline-secondary">Go to dashboard</a>
            </div>
        </div>

        <div class="kp-state-view" data-view="confirmed">
            <div class="kp-state-icon is-success"><i class="bi bi-check-lg" aria-hidden="true"></i></div>
            <h2>Payment confirmed</h2>
            <p>KES {{ number_format($payment->amount, 2) }} received for {{ $rent->monthName() }} {{ $rent->year }}.</p>
            <p class="kp-row-meta" id="receiptLine" @if(! $payment->mpesa_receipt_number) hidden @endif>
                M-Pesa receipt <strong id="receiptNumber">{{ $payment->mpesa_receipt_number }}</strong>
            </p>
            <div class="kp-state-actions">
                <a href="{{ route('tenant.payments') }}" class="btn btn-primary">View payment history</a>
            </div>
        </div>

        <div class="kp-state-view" data-view="failed">
            <div class="kp-state-icon is-danger"><i class="bi bi-x-lg" aria-hidden="true"></i></div>
            <h2>Payment failed</h2>
            <p id="failReason">{{ $payment->result_desc ?? 'The payment was not completed.' }}</p>
            <div class="kp-state-actions">
                <a href="{{ route('tenant.pay', $rent) }}" class="btn btn-primary">Try again</a>
                <a href="{{ route('tenant.dashboard') }}" class="btn btn-outline-secondary">Go to dashboard</a>
            </div>
        </div>
    </div>
@endsection

@if($state === 'pending')
@push('scripts')
<script>
    (function () {
        const card = document.getElementById('statusCard');
        const statusUrl = @json(route('tenant.payment.status', $payment));
        const maxChecks = 24;
        let checks = 0;

        const next = function () {
            if (checks < maxChecks) {
                setTimeout(check, 5000);
                return;
            }
            document.getElementById('waitNote').hidden = true;
            document.getElementById('slowNote').hidden = false;
            document.getElementById('checkAgain').hidden = false;
        };

        const check = function () {
            checks++;
            fetch(statusUrl, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) throw new Error('Status check failed');
                    return response.json();
                })
                .then(function (data) {
                    if (data.status === 'confirmed') {
                        if (data.mpesa_receipt_number) {
                            document.getElementById('receiptNumber').textContent = data.mpesa_receipt_number;
                            document.getElementById('receiptLine').hidden = false;
                        }
                        card.dataset.state = 'confirmed';
                    } else if (data.status === 'failed') {
                        if (data.result_desc) document.getElementById('failReason').textContent = data.result_desc;
                        card.dataset.state = 'failed';
                    } else {
                        next();
                    }
                })
                .catch(next);
        };

        setTimeout(check, 5000);
    })();
</script>
@endpush
@endif
