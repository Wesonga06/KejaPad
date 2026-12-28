@if($meters->isNotEmpty())
    <h3 class="kp-card-title mt-4 mb-3">Final readings in unit {{ $tenant->unit->unit_number }}</h3>
    @foreach($meters as $meter)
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
                <div class="form-text">{{ $meter->previous !== null ? 'Last reading was '.\App\Models\UtilityCharge::formatReading($meter->previous).'.' : 'No reading yet. Leave both blank to skip billing it.' }}</div>
                @error($key.'.current') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
        </div>
    @endforeach
@endif
