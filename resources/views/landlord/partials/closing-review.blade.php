@php($money = fn ($value) => 'KES '.number_format($value, 2))
<dl class="kp-details mb-3">
    <x-detail label="Unpaid rent">{{ $money($review->unpaid) }}</x-detail>
    <x-detail label="Deposit you still hold">{{ $money($review->deposit) }}</x-detail>
    <x-detail label="Unused credit">{{ $money($review->credit) }}</x-detail>
</dl>
<p class="text-muted small mb-2">Worked out for {{ $review->date->format('d M Y') }}. Rent is charged in full for the month they leave.</p>
@if($review->cancelled)
    <p class="text-muted small mb-2">Rent that will be cancelled: {{ implode(', ', $review->cancelled) }}. Anything already paid for those months goes to what they owe, then to credit.</p>
@endif
@if($review->added)
    <p class="text-muted small mb-2">Rent that will be added because they stayed longer: {{ implode(', ', $review->added) }}.</p>
@endif
@error('tenancy')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
@if($review->outstanding)
    <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input @error('acknowledged') is-invalid @enderror" name="acknowledged" id="acknowledged" value="{{ $review->signature }}" required>
        <label class="form-check-label" for="acknowledged">I have seen these amounts and want to end the tenancy anyway. They stay on record.</label>
        @error('acknowledged')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif
