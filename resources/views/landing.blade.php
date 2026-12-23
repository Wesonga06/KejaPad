@php
    $features = [
        ['buildings', 'Properties and units', 'Track every block, unit, rent amount and vacancy. Add utility charges only to the units that need them.', 'wide'],
        ['phone', 'M-Pesa rent', 'Tenants pay by STK Push. The rent record updates when M-Pesa confirms.', 'lime'],
        ['people', 'Tenants', 'Profiles, emergency contacts and full payment history. Invite tenants who already have an account.', ''],
        ['tools', 'Repairs', 'Tenants report. Caretakers fix and add photos. Each unit keeps its condition history.', ''],
        ['megaphone', 'Announcements', 'Post water, power and security notices to the right people.', ''],
        ['box-arrow-right', 'Move-outs and deposits', 'Notice, inspection, deposit settlement, then the unit is made ready again.', ''],
        ['bell', 'Arrears and alerts', 'Remind tenants about overdue rent, record formal notices, and spot problems such as repeated repairs early.', 'wide'],
        ['bar-chart', 'Reports', 'Export collection, arrears, occupancy and maintenance to PDF or Excel.', 'dark'],
    ];
    $roles = [
        ['Landlords', 'Run properties, tenants, rent and reports from one dashboard.'],
        ['Tenants', 'Check your balance, pay by M-Pesa and report repairs.'],
        ['Caretakers', 'See assigned jobs, update progress and keep a work history.'],
        ['Administrators', 'Approve landlords, manage users and set up payments and SMS.'],
    ];
    $steps = [
        ['Create your account', 'Register as a landlord. An administrator reviews and approves your account.', 'person-plus'],
        ['Add your properties', 'Create each property, then its units and their rent.', 'buildings'],
        ['Bring in tenants', 'Assign tenants to units, then create their login or invite their existing account.', 'people'],
        ['Collect rent', 'Rent is billed on the 1st of each month. Tenants pay by M-Pesa.', 'phone'],
    ];
    $ticker = ['Rent collection', 'M-Pesa STK Push', 'Arrears', 'Deposits', 'Move-outs', 'Repairs', 'Inspections', 'Turnovers', 'Notices', 'Reports'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KejaPad — Property Management System</title>
    <meta name="description" content="Manage properties, tenants, M-Pesa rent and repairs in one place.">
    @include('partials.theme-head')
    <link href="{{ asset('css/kejapad-landing.css') }}?v={{ @filemtime(public_path('css/kejapad-landing.css')) }}" rel="stylesheet">
</head>
<body class="lp">

<a class="kp-skip" href="#main">Skip to content</a>

<header class="lp-nav">
    <a href="{{ route('landing') }}" class="lp-nav-brand" aria-label="KejaPad home">@include('partials.brand')</a>
    <nav class="lp-links" aria-label="Main">
        <a href="#features">Features</a>
        <a href="#roles">Who it's for</a>
        <a href="#how-it-works">How it works</a>
        <a href="#qrcode">QR access</a>
    </nav>
    <div class="lp-nav-actions">
        @include('partials.theme-toggle')
        <a href="{{ route('login') }}" class="lp-login">Log in</a>
        <a href="{{ route('register') }}" class="btn btn-primary btn-arrow">Get started <x-arrow /></a>
    </div>
</header>

<main id="main">
    <section class="lp-hero">
        <h1 aria-label="Rent day, sorted.">
            @foreach(['Rent', 'day,', 'sorted.'] as $i => $word)
                <span aria-hidden="true" style="--i:{{ $i }}">{{ $word }}</span>
            @endforeach
        </h1>

        <div class="lp-hero-art">
            <div class="lp-disc"></div>
            @include('partials.skyline')
            <span class="lp-chip lp-chip-a"><i></i>Unit B4, rent received</span>
            <span class="lp-chip lp-chip-b"><i></i>Kitchen tap, fixed</span>
        </div>

        <div class="lp-hero-copy">
            <p>Property management for Kenyan landlords, tenants and caretakers, with M-Pesa built in.</p>
            <a href="{{ route('register') }}" class="btn btn-primary btn-arrow">Get started <x-arrow /></a>
        </div>

        <div class="lp-hero-stat" aria-hidden="true">
            <div class="d-flex justify-content-between align-items-center">
                <span>Rent collected</span><em>Example</em>
            </div>
            <strong>92%</strong>
            <div class="lp-bars">
                @foreach([30, 42, 36, 55, 48, 62, 58, 74, 68, 82, 90, 100] as $i => $height)
                    <span class="{{ $i > 8 ? 'on' : '' }}" style="height:{{ $height }}%; --i:{{ $i }}"></span>
                @endforeach
            </div>
        </div>
    </section>

    <div class="lp-ticker" aria-hidden="true">
        <div>
            @foreach([1, 2] as $copy)
                <ul>@foreach($ticker as $word)<li>{{ $word }}</li>@endforeach</ul>
            @endforeach
        </div>
    </div>

    <section class="lp-section" id="features">
        <div class="lp-head" data-reveal>
            <h2>One home for every property.</h2>
            <p>Rent, repairs, deposits and move-outs all read from the same record.</p>
        </div>
        <div class="lp-bento">
            @foreach($features as $i => [$icon, $title, $text, $style])
                <article class="lp-tile {{ $style ? 'is-'.$style : '' }}" data-reveal style="--delay:{{ ($i % 3) * 0.08 }}s">
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                    <div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="lp-section lp-steps" id="how-it-works">
        <div class="lp-steps-intro">
            <h2 data-reveal>From sign-up to rent in four moves.</h2>
            <p data-reveal>Set up one property first, then add the rest when you are ready.</p>
        </div>
        <ol class="lp-stack">
            @foreach($steps as $i => [$title, $text, $icon])
                <li style="--i:{{ $i }}">
                    <span class="lp-step-num">{{ $i + 1 }}</span>
                    <div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="lp-section" id="roles">
        <div class="lp-head is-left" data-reveal><h2>Everyone gets their own door.</h2></div>
        <ul class="lp-roles">
            @foreach($roles as [$role, $text])
                <li data-reveal>
                    <h3>{{ $role }}</h3>
                    <p>{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="lp-qr kp-on-dark" id="qrcode">
        <div data-reveal>
            <h2>Share it at the gate.</h2>
            <p>Print the QR code. Tenants scan it with a phone camera to open KejaPad and sign in. New tenants need their landlord to add them to a unit first.</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('register') }}" class="btn btn-gold btn-arrow">Create an account <x-arrow /></a>
                <a href="{{ route('qrcode') }}" class="btn lp-ghost" target="_blank" rel="noopener">Open QR page</a>
            </div>
        </div>
        <div class="lp-receipt" data-reveal style="--delay:.12s">
            <div class="lp-receipt-code">
                {!! QrCode::format('svg')->size(190)->color(6, 52, 58)->margin(0)->generate(config('app.url')) !!}
            </div>
            <dl>
                <div><dt>Properties</dt><dd>01</dd></div>
                <div><dt>Tenants</dt><dd>02</dd></div>
                <div><dt>Rent</dt><dd>03</dd></div>
                <div><dt>Repairs</dt><dd>04</dd></div>
            </dl>
            <p>Scan to open KejaPad</p>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div>
        @include('partials.brand')
        <p>Property and tenant management, built for Kenya.</p>
    </div>
    <nav aria-label="Footer">
        <a href="#features">Features</a>
        <a href="{{ route('login') }}">Log in</a>
        <a href="{{ route('register') }}">Register</a>
        <a href="{{ route('qrcode') }}">QR code</a>
        @if(config('app.contact_email'))
            <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a>
        @endif
    </nav>
    <small>&copy; {{ date('Y') }} KejaPad, Nairobi</small>
</footer>

</body>
</html>
