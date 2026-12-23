@props(['notification'])
<form method="POST" action="{{ route('notifications.open', $notification->id) }}">
    @csrf
    <button type="submit" @class(['kp-notif', 'is-unread' => $notification->unread()])>
        <span class="nf-icon"><i class="bi {{ $notification->unread() ? 'bi-bell-fill' : 'bi-bell' }}" aria-hidden="true"></i></span>
        <span class="nf-body">
            <span class="nf-text">{{ $notification->data['message'] ?? $notification->data['title'] ?? 'You have a new notification.' }}</span>
            <span class="nf-time">{{ $notification->created_at->diffForHumans() }}</span>
        </span>
        @if($notification->unread())
            <span class="nf-dot"><span class="visually-hidden">Unread</span></span>
        @endif
    </button>
</form>
