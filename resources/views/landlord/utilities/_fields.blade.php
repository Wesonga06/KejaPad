@php
    $selected = array_map('intval', (array) old('units', $utility?->units->pluck('id')->all() ?? []));
    $type = old('billing_type', $utility?->billing_type ?? 'fixed');
@endphp
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label class="form-label" for="name">Name</label>
        <input type="text" name="name" id="name" maxlength="60" required placeholder="e.g. Water, Garbage, Security"
               class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $utility?->name) }}">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="billing_type">How is it charged?</label>
        <select name="billing_type" id="billing_type" class="form-select @error('billing_type') is-invalid @enderror">
            @foreach(['fixed' => 'Same amount every month', 'metered' => 'By meter reading'] as $value => $label)
                <option value="{{ $value }}" @selected($type === $value) @disabled(($billed ?? false) && $utility->billing_type !== $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('billing_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="rate">Amount (KES)</label>
        <input type="number" name="rate" id="rate" step="0.01" min="0.01" required
               class="form-control @error('rate') is-invalid @enderror" value="{{ old('rate', $utility?->rate) }}">
        <div class="form-text">Per month, or per unit used if it has a meter.</div>
        @error('rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="measure">Measured in <span class="text-muted fw-normal">(meters only, optional)</span></label>
        <input type="text" name="measure" id="measure" maxlength="20" placeholder="e.g. m³ or kWh"
               class="form-control @error('measure') is-invalid @enderror" value="{{ old('measure', $utility?->measure) }}">
        @error('measure') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <fieldset>
            <legend class="form-label fs-6">Units that pay for it</legend>
            @if($units->isEmpty())
                <p class="text-muted mb-0">Add units to this property first, then choose them here.</p>
            @else
                <div class="d-flex flex-wrap gap-3">
                    @foreach($units as $unit)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="units[]" id="unit-{{ $unit->id }}" value="{{ $unit->id }}" @checked(in_array($unit->id, $selected, true))>
                            <label class="form-check-label" for="unit-{{ $unit->id }}">{{ $unit->unit_number }}</label>
                        </div>
                    @endforeach
                </div>
                <div class="form-text">Leave out units that don't use it or pay the supplier directly.</div>
            @endif
            @error('units.*') <div class="text-danger small">{{ $message }}</div> @enderror
        </fieldset>
    </div>
</div>
