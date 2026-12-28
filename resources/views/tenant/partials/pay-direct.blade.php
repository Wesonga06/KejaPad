@if($accounts->isEmpty())
    <div class="kp-card kp-empty">
        <i class="bi bi-wallet2" aria-hidden="true"></i>
        <p class="mb-0">Your landlord has not added payment details yet. Ask them how to pay.</p>
    </div>
@else
    <div class="kp-card">
        <form method="POST" action="{{ route('tenant.pay.submit', $rent) }}">
            @csrf
            <fieldset class="mb-4">
                <legend class="kp-card-title mb-2">1. Pay your landlord</legend>
                <p class="text-muted small">Pay from your phone or bank app, then choose the option you used.</p>
                @foreach($accounts as $account)
                    <div class="form-check mb-3">
                        <input type="radio" class="form-check-input" name="payment_account_id" id="account-{{ $account->id }}"
                               value="{{ $account->id }}" required @checked((int) old('payment_account_id', $accounts->count() === 1 ? $account->id : 0) === $account->id)>
                        <label class="form-check-label" for="account-{{ $account->id }}">
                            <strong>{{ $account->details() }}</strong><br>
                            <span class="text-muted small">{{ $account->typeLabel() }} &middot; Name: {{ $account->account_name }}@if($account->type === 'bank') &middot; PesaLink works too if your bank offers it @endif</span>
                        </label>
                    </div>
                @endforeach
                @error('payment_account_id')<div class="text-danger small">{{ $message }}</div>@enderror
            </fieldset>

            <h2 class="kp-card-title mb-2">2. Send the payment code</h2>
            <div class="mb-3">
                <label class="form-label" for="reference">M-Pesa code or bank reference</label>
                <input type="text" name="reference" id="reference" maxlength="50" autocomplete="off" autocapitalize="characters" required
                       class="form-control @error('reference') is-invalid @enderror" value="{{ old('reference') }}" aria-describedby="referenceHelp">
                @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text" id="referenceHelp">It is in your confirmation message.</div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6">
                    <label class="form-label" for="paid-amount">Amount you paid (KES)</label>
                    <input type="number" name="amount" id="paid-amount" inputmode="decimal" min="1" step="0.01" required
                           class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $rent->outstanding()) }}">
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-sm-6">
                    <label class="form-label" for="payment_date">Date paid</label>
                    <input type="date" name="payment_date" id="payment_date" max="{{ now('Africa/Nairobi')->toDateString() }}" required
                           class="form-control @error('payment_date') is-invalid @enderror" value="{{ old('payment_date', now('Africa/Nairobi')->toDateString()) }}">
                    @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100">Send to landlord</button>
            <p class="text-muted small mb-0 mt-3">Your balance changes once your landlord confirms the money arrived. If you owe for earlier months, those are cleared first.</p>
        </form>
    </div>
@endif
