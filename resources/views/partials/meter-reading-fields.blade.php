@php
    $key = $line->utility->id.'.'.$line->unit->id;
    $name = 'readings['.$line->utility->id.']['.$line->unit->id.']';
    $id = 'reading-'.$line->utility->id.'-'.$line->unit->id;
    $locked = $line->previous !== null && ! auth()->user()->isLandlord();
@endphp
<td data-label="Previous">
    @if($locked)
        {{ \App\Models\UtilityCharge::formatReading($line->previous) }}
    @else
        <div>
        <input type="number" step="0.001" min="0" inputmode="decimal" form="billing" name="{{ $name }}[previous]" id="{{ $id }}-previous"
               class="form-control form-control-sm @error('readings.'.$key.'.previous') is-invalid @enderror"
               aria-label="Previous {{ $line->utility->name }} reading for unit {{ $line->unit->unit_number }}"
               value="{{ old('readings.'.$key.'.previous', $line->previous !== null ? \App\Models\UtilityCharge::formatReading($line->previous) : '') }}">
        @error('readings.'.$key.'.previous') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @if($line->previous === null)
            <small class="text-muted">Reading when {{ $line->tenant->firstName() }} started{{ $line->last_known !== null ? '. Last tenant ended at '.\App\Models\UtilityCharge::formatReading($line->last_known) : '' }}</small>
        @endif
        </div>
    @endif
</td>
<td data-label="New reading"><div>
    <input type="number" step="0.001" min="0" inputmode="decimal" form="billing" name="{{ $name }}[current]" id="{{ $id }}-current"
           class="form-control form-control-sm @error('readings.'.$key.'.current') is-invalid @enderror"
           aria-label="New {{ $line->utility->name }} reading for unit {{ $line->unit->unit_number }}"
           value="{{ old('readings.'.$key.'.current') }}">
    @error('readings.'.$key.'.current') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div></td>
