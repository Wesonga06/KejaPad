@foreach(auth()->user()->tenancyInvitations()->with(['property.landlord', 'unit'])->get() as $invitation)
    <section class="kp-card mb-3" aria-labelledby="invitation-{{ $invitation->id }}">
        <h2 class="kp-card-title" id="invitation-{{ $invitation->id }}">Is this your home?</h2>
        <p class="text-muted">
            {{ $invitation->property->landlord->name }} invited you to link your account to this unit.
            Accept only if you rent it. They will see your name and email.
        </p>
        <dl class="kp-details">
            <x-detail label="Property">{{ $invitation->property->name }}, {{ $invitation->property->location }}</x-detail>
            <x-detail label="Unit">{{ $invitation->unit->unit_number }}</x-detail>
            <x-detail label="Monthly rent">KES {{ number_format((float) $invitation->unit->rent_amount, 2) }}</x-detail>
            <x-detail label="Move-in date">{{ $invitation->move_in_date->format('d M Y') }}</x-detail>
        </dl>
        @error('email') <p class="text-danger mt-3 mb-0" role="alert">{{ $message }}</p> @enderror
        <div class="d-flex flex-wrap gap-2 mt-3">
            <form method="POST" action="{{ route('tenant.invitations.accept', $invitation) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Accept</button>
            </form>
            <form method="POST" action="{{ route('tenant.invitations.decline', $invitation) }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">Decline</button>
            </form>
        </div>
    </section>
@endforeach
