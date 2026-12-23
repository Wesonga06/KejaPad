<form method="GET" class="kp-card mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-5">
            <label class="form-label" for="property_id">Property</label>
            <select name="property_id" id="property_id" class="form-select">
                @foreach($properties as $option)
                    <option value="{{ $option->id }}" @selected($option->is($property))>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" for="period">Month</label>
            <input type="month" name="period" id="period" class="form-control @error('period') is-invalid @enderror"
                   value="{{ $period }}" max="{{ now()->format('Y-m') }}" placeholder="YYYY-MM">
            @error('period') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12 col-md-3">
            <button type="submit" class="btn btn-outline-secondary w-100">Show</button>
        </div>
    </div>
</form>
