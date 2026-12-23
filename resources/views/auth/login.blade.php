@extends('layouts.auth')

@section('title', 'KejaPad — Sign In')
@section('heading', 'Welcome back')
@section('subtitle', 'Sign in to continue to your dashboard.')

@section('aside')
    <h2>Rent day, sorted.</h2>
    <p>Properties, tenants, M-Pesa rent and repairs, all in one place.</p>
@endsection

@section('content')
        @if (session('status'))
            <div class="alert alert-success mb-3">
                <i class="bi bi-check-circle me-2"></i>{{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" name="email" id="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email') }}"
                       placeholder="your@email.com"
                       required autofocus autocomplete="username">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0" for="passwordField">Password</label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="small fw-semibold">
                            Forgot password?
                        </a>
                    @endif
                </div>
                <div class="input-group">
                    <input type="password" name="password" id="passwordField"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Enter password"
                           required autocomplete="current-password">
                    <button type="button" class="btn-toggle" onclick="togglePassword()" aria-label="Show or hide password">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">
                    Keep me signed in
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-arrow w-100 justify-content-between">
                Sign in <x-arrow />
            </button>
        </form>

        <div class="auth-links">
            Don't have an account?
            <a href="{{ route('register') }}">Create one here</a>
        </div>
@endsection

@push('scripts')
<script>
    function togglePassword() {
        const field = document.getElementById('passwordField');
        const icon = document.getElementById('eyeIcon');
        const isText = field.type === 'text';
        field.type = isText ? 'password' : 'text';
        icon.className = isText ? 'bi bi-eye' : 'bi bi-eye-slash';
    }
</script>
@endpush
