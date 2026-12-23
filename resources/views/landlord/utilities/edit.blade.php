@extends('layouts.app')

@section('page-title', 'Edit Utility')

@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Edit {{ $utility->name }}</h1>
            <p class="kp-page-subtitle">{{ $property->name }}. Changes apply to new charges only.</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.properties.utilities.index', $property) }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </div>

    <div class="kp-card">
        <form method="POST" action="{{ route('landlord.utilities.update', $utility) }}">
            @csrf @method('PUT')
            @include('landlord.utilities._fields')
            <div class="form-check form-switch mt-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" class="form-check-input" role="switch" name="is_active" id="is_active" value="1" @checked(old('is_active', $utility->is_active))>
                <label class="form-check-label" for="is_active">Bill this utility</label>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Save changes</button>
        </form>
    </div>
@endsection
