@extends('layouts.app')

@section('page-title', 'Utilities')

@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Utilities at {{ $property->name }}</h1>
            <p class="kp-page-subtitle">Optional. Add only what you bill yourself, and choose which units pay for it.</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.utilities.index', ['property_id' => $property->id]) }}" class="btn btn-outline-primary">Readings and charges</a>
        </div>
    </div>

    <div class="kp-card mb-3">
        @if($utilities->isEmpty())
            <div class="kp-empty">
                <i class="bi bi-droplet" aria-hidden="true"></i>
                <p class="mb-0">No utilities here. Tenants are billed for rent only.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kp-stack align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Utility</th>
                            <th>Charge</th>
                            <th>Units</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($utilities as $utility)
                            <tr>
                                <td data-label="Utility" class="fw-semibold">{{ $utility->name }}</td>
                                <td data-label="Charge">{{ $utility->rateLabel() }}</td>
                                <td data-label="Units">{{ $utility->units->sortBy('unit_number', SORT_NATURAL)->pluck('unit_number')->join(', ') ?: 'None chosen' }}</td>
                                <td data-label="Status"><span class="kp-badge {{ $utility->is_active ? 'kp-badge-success' : 'kp-badge-muted' }}">{{ $utility->is_active ? 'On' : 'Off' }}</span></td>
                                <td data-label="Action" class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('landlord.utilities.edit', $utility) }}" class="btn btn-sm btn-outline-primary" aria-label="Edit {{ $utility->name }}">Edit</a>
                                        @if($utility->charges_count === 0)
                                            <form method="POST" action="{{ route('landlord.utilities.destroy', $utility) }}" onsubmit="return confirm('Delete this utility?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Delete {{ $utility->name }}">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($utilities->hasPages())
                <div class="mt-3">{{ $utilities->links() }}</div>
            @endif
        @endif
    </div>

    <div class="kp-card">
        <h2 class="kp-card-title mb-3">Add a utility</h2>
        <form method="POST" action="{{ route('landlord.properties.utilities.store', $property) }}">
            @csrf
            @include('landlord.utilities._fields', ['utility' => null])
            <button type="submit" class="btn btn-primary mt-3">Add utility</button>
        </form>
    </div>
@endsection
