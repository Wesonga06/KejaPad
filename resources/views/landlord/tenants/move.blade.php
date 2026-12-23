@extends('layouts.app')

@section('page-title', 'Move Tenant')

@section('content')
    @php($format = fn ($value) => \App\Models\UtilityCharge::formatReading($value))

    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Move {{ $tenant->full_name }}</h1>
            <p class="kp-page-subtitle">Now in {{ $tenant->property->name }}, Unit {{ $tenant->unit->unit_number }}. Their login, payments and deposit move with them.</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('landlord.tenants.show', $tenant) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>

    @if($units->isEmpty())
        <div class="kp-card kp-empty">
            <i class="bi bi-door-closed" aria-hidden="true"></i>
            <p class="mb-0">You have no vacant units to move this tenant into.</p>
        </div>
    @else
        <form method="GET" class="kp-card mb-3">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-9">
                    <label class="form-label" for="new-unit">New unit</label>
                    <select name="unit_id" id="new-unit" class="form-select @error('unit_id') is-invalid @enderror" required>
                        <option value="">Choose a vacant unit</option>
                        @foreach($units->groupBy('property.name') as $propertyName => $group)
                            <optgroup label="{{ $propertyName }}">
                                @foreach($group as $unit)
                                    <option value="{{ $unit->id }}" @selected($target?->is($unit))>{{ $unit->unit_number }}, KES {{ number_format((float) $unit->rent_amount, 2) }} a month</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('unit_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn {{ $target ? 'btn-outline-secondary' : 'btn-primary' }} w-100">{{ $target ? 'Change unit' : 'Continue' }}</button>
                </div>
            </div>
        </form>
    @endif

    @if($target)
        <form method="POST" action="{{ route('landlord.tenants.move.store', $tenant) }}" class="kp-card">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $target->id }}">

            <h2 class="kp-card-title mb-3">Unit {{ $tenant->unit->unit_number }} to unit {{ $target->unit_number }}</h2>
            <dl class="kp-details mb-3">
                <x-detail label="Rent for the month of the move">KES {{ number_format((float) $tenant->unit->rent_amount, 2) }} (unit {{ $tenant->unit->unit_number }})</x-detail>
                <x-detail label="Rent from the 1st of the next month">KES {{ number_format((float) $target->rent_amount, 2) }} (unit {{ $target->unit_number }})</x-detail>
                <x-detail label="Security deposit">Stays with the tenant, amount unchanged</x-detail>
            </dl>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="moved_on">Date they moved</label>
                    <input type="date" name="moved_on" id="moved_on" required class="form-control @error('moved_on') is-invalid @enderror"
                           value="{{ old('moved_on', now()->toDateString()) }}" min="{{ $earliest->toDateString() }}" max="{{ now()->toDateString() }}">
                    @error('moved_on') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            @if($finalMeters->isNotEmpty())
                <h3 class="kp-card-title mt-4 mb-3">Final readings in unit {{ $tenant->unit->unit_number }}</h3>
                @foreach($finalMeters as $meter)
                    @php($key = 'final_readings.'.$meter->utility->id)
                    <div class="row g-3 mb-2">
                        @if($meter->previous === null)
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="previous-{{ $meter->utility->id }}">{{ $meter->utility->name }} when they started</label>
                                <input type="number" step="0.001" min="0" name="final_readings[{{ $meter->utility->id }}][previous]" id="previous-{{ $meter->utility->id }}"
                                       class="form-control @error($key.'.previous') is-invalid @enderror" value="{{ old($key.'.previous') }}">
                                @error($key.'.previous') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endif
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="final-{{ $meter->utility->id }}">{{ $meter->utility->name }} now</label>
                            <input type="number" step="0.001" min="0" name="final_readings[{{ $meter->utility->id }}][current]" id="final-{{ $meter->utility->id }}" @required($meter->previous !== null)
                                   class="form-control @error($key.'.current') is-invalid @enderror" value="{{ old($key.'.current') }}">
                            <div class="form-text">{{ $meter->previous !== null ? 'Last reading was '.$format($meter->previous).'.' : 'No reading yet. Leave both blank to skip billing it.' }}</div>
                            @error($key.'.current') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                @endforeach
            @endif

            @if($startingMeters->isNotEmpty())
                <h3 class="kp-card-title mt-4 mb-3">Starting readings in unit {{ $target->unit_number }}</h3>
                <div class="row g-3">
                    @foreach($startingMeters as $meter)
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="starting-{{ $meter->utility->id }}">{{ $meter->utility->name }} now</label>
                            <input type="number" step="0.001" min="0" name="starting_readings[{{ $meter->utility->id }}]" id="starting-{{ $meter->utility->id }}"
                                   class="form-control @error('starting_readings.'.$meter->utility->id) is-invalid @enderror" value="{{ old('starting_readings.'.$meter->utility->id) }}">
                            <div class="form-text">{{ $meter->last_known !== null ? 'The last tenant ended at '.$format($meter->last_known).'. ' : '' }}If blank, you will be asked at the first bill.</div>
                            @error('starting_readings.'.$meter->utility->id) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="btn btn-primary mt-4">Move to unit {{ $target->unit_number }}</button>
        </form>
    @endif
@endsection
