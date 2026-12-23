<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KejaPad')</title>
    @include('partials.theme-head')
    @stack('styles')
</head>
<body class="kp-auth-body">

<div class="auth-wrapper @hasSection('aside') @else is-single @endif">
    @hasSection('aside')
        <aside class="auth-left kp-on-dark">
            <a href="{{ route('landing') }}">@include('partials.brand')</a>
            <div>@yield('aside')</div>
            @include('partials.skyline')
        </aside>
    @endif

    <main class="auth-right">
        <div class="auth-top">
            <a href="{{ route('landing') }}" class="small">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to home
            </a>
            @include('partials.theme-toggle')
        </div>

        <h1>@yield('heading')</h1>
        <p class="subtitle">@yield('subtitle')</p>

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
