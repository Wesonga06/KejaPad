@extends('layouts.app')

@section('page-title', 'Pay Rent')

@section('content')
    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">Pay rent</h2>
            <p class="kp-page-subtitle">
                {{ $rent->monthName() }} {{ $rent->year }} &middot;
                {{ $tenant->property->name }}, Unit {{ $tenant->unit->unit_number }}
            </p>
        </div>
    </div>

    <div class="row g-3 kp-pay">
        <div class="col-12 col-lg-5 order-lg-2">
            <section class="kp-panel kp-rent" aria-labelledby="balance-heading">
                <h2 class="kp-card-title" id="balance-heading">Balance to pay</h2>
                <div class="kp-rent-amount"><small>KES</small> {{ number_format($rent->outstanding(), 2) }}</div>
                <p class="kp-rent-foot mb-0">
                    <span>KES {{ number_format($rent->amount_paid, 2) }} of {{ number_format($rent->amount_due, 2) }} paid</span>
                    <span>Due {{ $rent->due_date->format('d M Y') }}</span>
                </p>
            </section>
        </div>

        <div class="col-12 col-lg-7 order-lg-1">
            @if($pendingPayment)
                <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <span>
                        You have a <strong>pending payment</strong> of
                        <strong>KES {{ number_format($pendingPayment->amount, 2) }}</strong>
                        sent to <strong>{{ $pendingPayment->phone_number }}</strong>.
                    </span>
                    <a href="{{ route('tenant.payment.pending', $rent) }}" class="btn btn-warning btn-sm">Check status</a>
                </div>
            @endif

            @if($rent->outstanding() <= 0)
                <div class="kp-card kp-empty">
                    <i class="bi bi-check-circle" aria-hidden="true"></i>
                    <p>This month is fully paid. There is nothing to pay.</p>
                    <a href="{{ route('tenant.payments') }}" class="btn btn-outline-secondary">View payment history</a>
                </div>
            @else
                @if($awaiting > 0)
                    <div class="alert alert-info">
                        KES {{ number_format($awaiting, 2) }} is waiting for your landlord to confirm.
                        <a href="{{ route('tenant.payments') }}">See what you reported</a>
                    </div>
                @endif
                @include('tenant.partials.pay-direct')
                @if($promptEnabled)
                <div class="kp-card mt-3">
                    <h2 class="kp-card-title mb-3">Or pay with an M-Pesa prompt</h2>
                    <form method="POST" action="{{ route('tenant.pay.initiate', $rent) }}" id="payForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="phone">M-Pesa phone number</label>
                            <input type="tel" name="phone" id="phone" inputmode="tel" autocomplete="tel"
                                   class="form-control form-control-lg @error('phone') is-invalid @enderror"
                                   placeholder="e.g. 0712345678" value="{{ old('phone', $tenant->phone) }}"
                                   aria-describedby="phoneHelp" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text" id="phoneHelp">The payment prompt goes to this Safaricom number.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="amount">Amount (KES)</label>
                            <input type="number" name="amount" id="amount" inputmode="decimal"
                                   class="form-control form-control-lg @error('amount') is-invalid @enderror"
                                   value="{{ old('amount', $rent->outstanding()) }}"
                                   min="1" max="{{ $rent->outstanding() }}" step="0.01"
                                   aria-describedby="amountHelp" required>
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text" id="amountHelp">Pay the full balance, or enter a smaller amount to pay part of it.</div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg btn-arrow w-100 justify-content-between" id="payBtn">
                            <span id="payLabel">Pay now via M-Pesa</span> <x-arrow />
                        </button>
                    </form>

                    <ol class="kp-steps">
                        <li>Tap Pay now</li>
                        <li>Enter your M-Pesa PIN when your phone asks</li>
                        <li>Your payment is recorded automatically</li>
                    </ol>
                </div>
                @endif
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('payForm');
        if (!form) return;
        const button = document.getElementById('payBtn');
        const label = document.getElementById('payLabel');
        const idleText = label.textContent;
        form.addEventListener('submit', function () {
            button.disabled = true;
            label.textContent = 'Sending prompt to your phone…';
        });
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            label.textContent = idleText;
        });
    })();
</script>
@endpush
