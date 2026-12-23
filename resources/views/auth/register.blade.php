@extends('layouts.auth')

@section('title', 'KejaPad — Create Account')
@section('heading', 'Create your account')
@section('subtitle', 'Fill in the details below to get started.')

@section('aside')
    <h2>Every unit in one view.</h2>
    <p>Add your properties, bring in your tenants, then collect rent through M-Pesa.</p>
@endsection

@section('content')
        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" name="name" id="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}"
                       placeholder="e.g. John Kamau"
                       required autofocus autocomplete="name">
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" name="email" id="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email') }}"
                       placeholder="your@email.com"
                       required autocomplete="username">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <span class="form-label d-block" id="roleLabel">I am registering as</span>
                <div class="role-select" role="radiogroup" aria-labelledby="roleLabel">
                    <label class="role-option {{ old('role') === 'landlord' ? 'selected' : '' }}"
                           id="label-landlord">
                        <input type="radio" name="role" value="landlord"
                               {{ old('role') === 'landlord' ? 'checked' : '' }}
                               onchange="selectRole('landlord')">
                        <i class="bi bi-buildings" aria-hidden="true"></i>
                        <span class="role-label">Landlord</span>
                    </label>

                    <label class="role-option {{ old('role') === 'caretaker' ? 'selected' : '' }}"
                           id="label-caretaker">
                        <input type="radio" name="role" value="caretaker"
                               {{ old('role') === 'caretaker' ? 'checked' : '' }}
                               onchange="selectRole('caretaker')">
                        <i class="bi bi-tools" aria-hidden="true"></i>
                        <span class="role-label">Caretaker</span>
                    </label>

                    <label class="role-option {{ old('role') === 'tenant' ? 'selected' : '' }}"
                           id="label-tenant">
                        <input type="radio" name="role" value="tenant"
                               {{ old('role') === 'tenant' ? 'checked' : '' }}
                               onchange="selectRole('tenant')">
                        <i class="bi bi-house-door" aria-hidden="true"></i>
                        <span class="role-label">Tenant</span>
                    </label>
                </div>
                @error('role')
                    <div class="text-danger mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3 d-none" id="caretakerInvitationBlock">
                <label class="form-label" for="invitationCode">Invitation Code <span class="text-danger">*</span></label>
                <input type="text" name="invitation_code" id="invitationCode"
                       class="form-control @error('invitation_code') is-invalid @enderror"
                       value="{{ old('invitation_code', $prefillCode) }}"
                       placeholder="KEJA-7X9P-2KLM"
                       autocomplete="off" autocapitalize="characters" spellcheck="false">
                @error('invitation_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <button type="button"
                        class="btn btn-sm btn-outline-primary mt-2"
                        onclick="verifyInvitationCode()">
                    <i class="bi bi-patch-check me-1"></i> Verify Code
                </button>
                <div id="invitationResult" class="small mt-2"></div>
                <div class="form-text">
                    Enter the code your landlord shared. A caretaker account can only be created with a valid invitation from an active landlord.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="passwordField">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="passwordField"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Min 8 characters"
                           required autocomplete="new-password">
                    <button type="button" class="btn-toggle"
                            onclick="togglePassword('passwordField', 'eyeIcon1')" aria-label="Show or hide password">
                        <i class="bi bi-eye" id="eyeIcon1"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label" for="confirmField">Confirm Password</label>
                <div class="input-group">
                    <input type="password" name="password_confirmation" id="confirmField"
                           class="form-control"
                           placeholder="Repeat password"
                           required autocomplete="new-password">
                    <button type="button" class="btn-toggle"
                            onclick="togglePassword('confirmField', 'eyeIcon2')" aria-label="Show or hide password">
                        <i class="bi bi-eye" id="eyeIcon2"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-arrow w-100 justify-content-between">
                Create my account <x-arrow />
            </button>
        </form>

        <div class="auth-links">
            Already have an account?
            <a href="{{ route('login') }}">Sign in here</a>
        </div>
@endsection

@push('scripts')
<script>
    function togglePassword(fieldId, iconId) {
        const field  = document.getElementById(fieldId);
        const icon   = document.getElementById(iconId);
        const isText = field.type === 'text';
        field.type   = isText ? 'password' : 'text';
        icon.className = isText ? 'bi bi-eye' : 'bi bi-eye-slash';
    }

    function selectRole(role) {
        ['landlord', 'caretaker', 'tenant'].forEach(function (r) {
            const el = document.getElementById('label-' + r);
            if (el) el.classList.remove('selected');
        });
        const selected = document.getElementById('label-' + role);
        if (selected) selected.classList.add('selected');

        const block = document.getElementById('caretakerInvitationBlock');
        if (block) block.classList.toggle('d-none', role !== 'caretaker');
    }

    function verifyInvitationCode() {
        const input  = document.getElementById('invitationCode');
        const email  = document.getElementById('email');
        const result = document.getElementById('invitationResult');

        result.style.color = 'var(--kp-muted)';
        result.textContent = 'Checking invitation…';

        fetch("{{ route('register.verify-invitation-code') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                invitation_code: input ? input.value : '',
                email: email ? email.value : '',
            }),
        })
        .then(function (response) {
            return response.json().then(function (body) {
                return { ok: response.ok, body: body };
            });
        })
        .then(function (res) {
            const body = res.body || {};
            if (res.ok && body.valid) {
                result.style.color = 'var(--kp-success)';
                result.textContent = 'Valid invitation'
                    + (body.property ? ' for ' + body.property : '')
                    + (body.landlord ? ' (landlord: ' + body.landlord + ')' : '') + '.';
            } else {
                result.style.color = 'var(--kp-danger)';
                result.textContent = body.error
                    || (body.errors && body.errors.invitation_code && body.errors.invitation_code[0])
                    || 'This invitation code is not valid.';
            }
        })
        .catch(function () {
            result.style.color = 'var(--kp-danger)';
            result.textContent = 'Could not verify the code. Please try again.';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        let checked = document.querySelector('input[name="role"]:checked');
        const codeField = document.getElementById('invitationCode');

        if (!checked && codeField && codeField.value) {
            const caretaker = document.querySelector('input[name="role"][value="caretaker"]');
            if (caretaker) caretaker.checked = true;
            checked = caretaker;
        }

        if (checked) selectRole(checked.value);
    });
</script>
@endpush
