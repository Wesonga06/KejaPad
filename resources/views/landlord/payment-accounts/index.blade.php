@extends('layouts.app')

@section('page-title', 'How You Get Paid')

@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">How you get paid</h1>
            <p class="kp-page-subtitle">Tenants see these details and pay you directly. KejaPad never holds the money.</p>
        </div>
    </div>

    @if($uncovered->isNotEmpty())
        <div class="alert alert-warning">
            Tenants at {{ $uncovered->pluck('name')->join(', ', ' and ') }} have no payment details to use. Add some for them, or set one to all properties.
        </div>
    @endif

    <div class="kp-card mb-3">
        @if($accounts->isEmpty())
            <div class="kp-empty">
                <i class="bi bi-wallet2" aria-hidden="true"></i>
                <p class="mb-0">No payment details yet. Add one below so tenants know where to pay.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table kp-stack align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Type</th><th>Details</th><th>Property</th><th>Name</th><th>Status</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $row)
                            <tr>
                                <td data-label="Type">{{ $row->typeLabel() }}</td>
                                <td data-label="Details" class="fw-semibold">{{ $row->details() }}</td>
                                <td data-label="Property">{{ $row->property?->name ?? 'All properties' }}</td>
                                <td data-label="Name">{{ $row->account_name }}</td>
                                <td data-label="Status"><span class="kp-badge {{ $row->is_active ? 'kp-badge-success' : 'kp-badge-muted' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span></td>
                                <td data-label="Action" class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('landlord.payment-accounts.edit', $row) }}" class="btn btn-sm btn-outline-primary" aria-label="Edit {{ $row->details() }}">Edit</a>
                                        <form method="POST" action="{{ route('landlord.payment-accounts.destroy', $row) }}" onsubmit="return confirm('Remove these payment details?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Remove {{ $row->details() }}">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($accounts->hasPages())
                <div class="mt-3">{{ $accounts->links() }}</div>
            @endif
        @endif
    </div>

    <div class="kp-card">
        <h2 class="kp-card-title mb-1">Add payment details</h2>
        <p class="text-muted small mb-3">Add as many options as you like. Tenants see the ones for their property and choose one when they pay.</p>
        <form method="POST" action="{{ route('landlord.payment-accounts.store') }}">
            @csrf
            @include('landlord.payment-accounts._fields', ['account' => null])
            <button type="submit" class="btn btn-primary mt-3">Add payment details</button>
        </form>
    </div>
@endsection
