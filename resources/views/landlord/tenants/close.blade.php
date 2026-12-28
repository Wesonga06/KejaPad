@extends('layouts.app')

@section('page-title', 'End Tenancy')

@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">End {{ $tenant->full_name }}'s tenancy</h1>
            <p class="kp-page-subtitle">{{ $tenant->property->name }}, Unit {{ $tenant->unit->unit_number }}. They keep their login to see their own records.</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.tenants.show', $tenant) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>

    @if($blocker)
        <div class="alert alert-warning">{{ $blocker }}</div>
    @endif

    <form method="POST" action="{{ route('landlord.tenants.deactivate', $tenant) }}" class="kp-card">
        @csrf @method('PATCH')
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <label class="form-label" for="moved_out_on">Date they left</label>
                <input type="date" name="moved_out_on" id="moved_out_on" required max="{{ today()->toDateString() }}"
                       class="form-control @error('moved_out_on') is-invalid @enderror" value="{{ $date }}">
                @error('moved_out_on') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">If this changes the amounts below, you will be asked to check them again.</div>
            </div>
        </div>

        @include('landlord.partials.final-readings')

        <h2 class="kp-card-title mt-4 mb-3">What is still outstanding</h2>
        @include('landlord.partials.closing-review')

        <button type="submit" class="btn btn-danger mt-2" @disabled($blocker)>End tenancy</button>
    </form>
@endsection
