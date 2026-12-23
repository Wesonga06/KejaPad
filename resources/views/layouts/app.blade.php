<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KejaPad - {{ $title ?? 'Dashboard' }}</title>

    @include('partials.theme-head')
    @stack('styles')
</head>
<body>

<a class="kp-skip" href="#content">Skip to content</a>

<button class="sidebar-overlay" id="sidebarOverlay" type="button" aria-label="Close navigation" aria-hidden="true" tabindex="-1"></button>

<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-brand kp-on-dark">
        <a href="{{ route('dashboard') }}" aria-label="KejaPad dashboard">@include('partials.brand')</a>
    </div>

    <nav class="sidebar-nav" aria-label="Primary">
        @include('partials.sidebar-nav')
    </nav>

    <div class="sidebar-user">
        <div class="kp-avatar sm">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
        <div class="su-meta">
            <div class="su-name">{{ auth()->user()->name }}</div>
            <div class="su-role">{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="su-logout" title="Logout" aria-label="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </button>
        </form>
    </div>
</aside>

<div class="main-content">

    @php
        $kpUser = auth()->user();
        $kpNotifications = $kpUser->notifications()->latest()->take(5)->get();
        $kpUnread = $kpUser->unreadNotifications()->count();
    @endphp

    <header class="topbar">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>
        <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>

        @if($kpUser->isLandlord())
            <form class="topbar-search" method="GET" action="{{ route('landlord.tenants.index') }}" role="search">
                <i class="bi bi-search"></i>
                <input type="search" name="q" value="{{ request('q') }}"
                       aria-label="Search tenants" placeholder="Search tenants by name or phone">
            </form>
        @endif

        <div class="topbar-actions">
            @include('partials.theme-toggle')

            <div class="dropdown">
                <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications{{ $kpUnread > 0 ? ', '.$kpUnread.' unread' : '' }}">
                    <i class="bi bi-bell"></i>
                    @if($kpUnread > 0)
                        <span class="kp-dot">{{ $kpUnread > 9 ? '9+' : $kpUnread }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end kp-menu">
                    <div class="kp-menu-header d-flex align-items-center justify-content-between gap-3">
                        <span>Notifications</span>
                        @if($kpUnread > 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                <button type="submit" class="kp-link-btn">Mark all read</button>
                            </form>
                        @endif
                    </div>
                    @forelse($kpNotifications as $notification)
                        <x-notification :notification="$notification" />
                    @empty
                        <div class="kp-empty-inline">
                            <i class="bi bi-bell-slash d-block mb-1 fs-5" aria-hidden="true"></i>
                            No notifications yet
                        </div>
                    @endforelse
                    @if($kpNotifications->isNotEmpty())
                        <a class="dropdown-item text-center fw-semibold" href="{{ route('notifications.index') }}">See all</a>
                    @endif
                </div>
            </div>

            <div class="dropdown">
                <button class="topbar-profile" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu for {{ $kpUser->name }}">
                    <div class="kp-avatar sm">{{ strtoupper(substr($kpUser->name, 0, 2)) }}</div>
                    <div class="tp-meta d-none d-md-block">
                        <div class="tp-name">{{ $kpUser->name }}</div>
                        <div class="tp-role">{{ ucfirst(str_replace('_', ' ', $kpUser->role)) }}</div>
                    </div>
                    <i class="bi bi-chevron-down text-muted d-none d-md-block" style="font-size:0.7rem;"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end kp-menu">
                    <div class="kp-menu-header">{{ $kpUser->email }}</div>
                    @if($kpUser->isTenant())
                        <a class="dropdown-item" href="{{ route('tenant.profile') }}">
                            <i class="bi bi-person me-2"></i> My Profile
                        </a>
                    @else
                        <a class="dropdown-item" href="{{ route('profile.edit') }}">
                            <i class="bi bi-gear me-2"></i> Settings
                        </a>
                    @endif
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="page-content" id="content" tabindex="-1">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" role="alert" aria-labelledby="form-errors-heading">
                <strong id="form-errors-heading">Please review the following:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@stack('scripts')
</body>
</html>
