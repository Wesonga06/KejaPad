@extends('layouts.app')

@section('page-title', 'Account Setup Pending')

@section('content')
    @include('tenant.partials.invitations')

    @if(auth()->user()->tenancyInvitations()->doesntExist())
    <div class="kp-card kp-state" role="status">
        <div class="kp-state-icon is-waiting"><i class="bi bi-house-door" aria-hidden="true"></i></div>
        <h2>Your unit isn't linked yet</h2>
        <p>
            Rent, repairs, announcements and your deposit will show here once your landlord
            links this account to your unit. Ask them to set it up.
        </p>
        <p class="kp-row-meta mb-0">Signed in as <strong>{{ auth()->user()->email }}</strong></p>
        <div class="kp-state-actions">
            <a href="{{ route('tenant.profile') }}" class="btn btn-outline-secondary">My profile</a>
        </div>
    </div>
    @endif
@endsection
