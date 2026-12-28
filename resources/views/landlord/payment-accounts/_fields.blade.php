@php($type = old('type', $account?->type ?? 'mpesa_number'))
<div class="row g-3">
    @if($properties->count() > 1 || $account?->property_id || $errors->has('property_id'))
        <div class="col-12">
            <label class="form-label" for="property_id">Property</label>
            <select name="property_id" id="property_id" class="form-select @error('property_id') is-invalid @enderror">
                <option value="">All properties</option>
                @foreach($properties as $property)
                    <option value="{{ $property->id }}" @selected((string) old('property_id', $account?->property_id) === (string) $property->id)>{{ $property->name }}{{ $property->trashed() ? ' (archived)' : '' }}</option>
                @endforeach
            </select>
            <div class="form-text">Only tenants at this property see these details. Choose all properties to show them to everyone.</div>
            @error('property_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endif
    <div class="col-12 col-md-6">
        <label class="form-label" for="type">How tenants pay you</label>
        <select name="type" id="type" class="form-select @error('type') is-invalid @enderror">
            @foreach(\App\Models\PaymentAccount::TYPES as $value => $label)
                <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="number">Phone, Pochi, till, paybill or account number</label>
        <input type="text" name="number" id="number" maxlength="40" required class="form-control @error('number') is-invalid @enderror" value="{{ old('number', $account?->number) }}">
        @error('number') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="account_name">Registered name</label>
        <input type="text" name="account_name" id="account_name" maxlength="100" required class="form-control @error('account_name') is-invalid @enderror" value="{{ old('account_name', $account?->account_name) }}">
        <div class="form-text">The name tenants see when they pay, so they know it is you.</div>
        @error('account_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="account_reference">Paybill account number <span class="text-muted fw-normal">(paybill only)</span></label>
        <input type="text" name="account_reference" id="account_reference" maxlength="60" placeholder="e.g. 12345 or Your unit number" class="form-control @error('account_reference') is-invalid @enderror" value="{{ old('account_reference', $account?->account_reference) }}">
        @error('account_reference') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="bank_name">Bank <span class="text-muted fw-normal">(bank account only)</span></label>
        <input type="text" name="bank_name" id="bank_name" maxlength="60" class="form-control @error('bank_name') is-invalid @enderror" value="{{ old('bank_name', $account?->bank_name) }}">
        @error('bank_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="current_password">Your KejaPad password</label>
        <input type="password" name="current_password" id="current_password" autocomplete="current-password" required class="form-control @error('current_password') is-invalid @enderror">
        <div class="form-text">Needed because this decides where your rent goes.</div>
        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
