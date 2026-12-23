@extends('layouts.app')

@section('page-title', 'Account Setup Pending')


@section('content')
    <div class="kp-card kp-empty" role="status">
        <i class="bi bi-person-exclamation"
           style="font-size:3rem; color:var(--kp-warning);"></i>
        <h1 class="kp-page-title mt-3">Profile Not Set Up Yet</h1>
        <p class="text-muted">
            Your tenant profile has not been linked to your account yet.<br>
            Please contact your landlord to have your profile set up.
        </p>
        <p class="text-muted" style="font-size:0.85rem;">
            Logged in as: <strong>{{ auth()->user()->email }}</strong>
        </p>
    </div>
@endsection
