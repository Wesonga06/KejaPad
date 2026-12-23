@extends('layouts.app')

@section('page-title', 'Utilities')

@section('content')
    @php
        $periodLabel = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $period)->format('F Y');
        $open = $lines->whereNull('charge');
        $total = $lines->sum(fn ($line) => (float) $line->charge?->amount);
    @endphp

    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Utilities</h1>
            <p class="kp-page-subtitle">Enter meter readings and bill utilities on top of rent.</p>
        </div>
        @if($property)
            <div class="kp-page-actions">
                <a href="{{ route('landlord.properties.utilities.index', $property) }}" class="btn btn-primary">Set up utilities</a>
            </div>
        @endif
    </div>

    @if(! $property)
        <div class="kp-card kp-empty">
            <i class="bi bi-buildings" aria-hidden="true"></i>
            <p class="mb-3">Add a property before setting up utilities.</p>
            <a href="{{ route('landlord.properties.create') }}" class="btn btn-primary">Add property</a>
        </div>
    @else
        @include('partials.utility-filter')

        @if($lines->isEmpty())
            <div class="kp-card kp-empty">
                <i class="bi bi-droplet" aria-hidden="true"></i>
                <p class="mb-0">{{ $property->utilities_count === 0 ? 'No utilities are set up here. Tenants are billed for rent only.' : 'No occupied unit had a utility to bill in '.$periodLabel.'.' }}</p>
            </div>
        @else
            <form method="POST" id="billing" action="{{ route('landlord.utility-charges.store', $property) }}">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
            </form>

            @foreach($lines->groupBy(fn ($line) => $line->utility->id) as $group)
                @php($utility = $group->first()->utility)
                <div class="kp-card mb-3">
                    <div class="kp-card-header">
                        <h2 class="kp-card-title">{{ $utility->name }}</h2>
                        <span class="kp-card-subtitle">{{ $utility->rateLabel() }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table kp-stack align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Unit</th>
                                    @if($utility->isMetered())
                                        <th>Previous</th>
                                        <th>New reading</th>
                                    @endif
                                    <th class="text-end">Charge</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group as $line)
                                    <tr>
                                        <td data-label="Unit"><div><span class="fw-semibold">{{ $line->unit->unit_number }}</span> <span class="text-muted d-block">{{ $line->tenant->full_name }}</span></div></td>
                                        @if($line->charge)
                                            @if($utility->isMetered())
                                                <td data-label="Previous">{{ \App\Models\UtilityCharge::formatReading($line->charge->previous_reading) }}</td>
                                                <td data-label="New reading">{{ \App\Models\UtilityCharge::formatReading($line->charge->current_reading) }}</td>
                                            @endif
                                            <td data-label="Charge" class="text-end fw-semibold">KES {{ number_format((float) $line->charge->amount, 2) }}</td>
                                            <td data-label="Action" class="text-end">
                                                <form method="POST" action="{{ route('landlord.utility-charges.destroy', $line->charge) }}" onsubmit="return confirm('Remove this charge? The tenant will no longer see it.')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Remove {{ $utility->name }} charge for unit {{ $line->unit->unit_number }}">Remove</button>
                                                </form>
                                            </td>
                                        @elseif($utility->isMetered())
                                            @include('partials.meter-reading-fields')
                                            <td data-label="Charge" class="text-end text-muted">Not billed</td>
                                            <td></td>
                                        @else
                                            <td data-label="Charge" class="text-end text-muted">Not billed</td>
                                            <td data-label="Action" class="text-end">
                                                <div class="form-check d-inline-block">
                                                    <input type="checkbox" class="form-check-input" form="billing" name="fixed[{{ $utility->id }}][]" value="{{ $line->unit->id }}" id="fixed-{{ $utility->id }}-{{ $line->unit->id }}" @checked(old('period') ? in_array((string) $line->unit->id, (array) old('fixed.'.$utility->id, []), true) : $line->preselected)>
                                                    <label class="form-check-label" for="fixed-{{ $utility->id }}-{{ $line->unit->id }}">Bill</label>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="kp-card d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <strong>KES {{ number_format($total, 2) }} billed for {{ $periodLabel }}</strong>
                    <span class="text-muted d-block">Fixed charges are also billed automatically when monthly rent is created. Payments for utilities can't be recorded in KejaPad yet.</span>
                </div>
                @if($open->isNotEmpty())
                    <button type="submit" form="billing" class="btn btn-primary">Bill {{ $periodLabel }}</button>
                @endif
            </div>
        @endif
    @endif
@endsection
