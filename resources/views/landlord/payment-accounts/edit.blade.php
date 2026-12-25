@extends('layouts.app')

@section('page-title', 'Edit Payment Details')

@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Edit payment details</h1>
            <p class="kp-page-subtitle">Tenants see the change right away. Past payments keep the old details.</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.payment-accounts.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </div>

    <div class="kp-card">
        <form method="POST" action="{{ route('landlord.payment-accounts.update', $account) }}">
            @csrf @method('PUT')
            @include('landlord.payment-accounts._fields')
            <div class="form-check form-switch mt-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" class="form-check-input" role="switch" name="is_active" id="is_active" value="1" @checked(old('is_active', $account->is_active))>
                <label class="form-check-label" for="is_active">Show to tenants</label>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Save changes</button>
        </form>
    </div>
@endsection
