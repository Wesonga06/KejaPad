@extends('layouts.app')

@section('page-title', 'Notifications')

@section('content')
    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">Notifications</h2>
            <p class="kp-page-subtitle">{{ $unreadCount > 0 ? $unreadCount.' unread' : 'You are all caught up.' }}</p>
        </div>
        @if($unreadCount > 0)
            <div class="kp-page-actions">
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">Mark all read</button>
                </form>
            </div>
        @endif
    </div>

    <div class="kp-card">
        @forelse($notifications as $notification)
            <x-notification :notification="$notification" />
        @empty
            <div class="kp-empty">
                <i class="bi bi-bell-slash" aria-hidden="true"></i>
                <p class="mb-0">No notifications yet.</p>
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="mt-3">{{ $notifications->links() }}</div>
    @endif
@endsection
