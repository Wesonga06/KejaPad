<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()->notifications()->findOrFail($notification);
        $record->markAsRead();

        return redirect()->to($this->destination($record, $request->user()));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    private function destination(DatabaseNotification $notification, User $user): string
    {
        $data = $notification->data;

        if (! empty($data['url'])) {
            $path = '/'.ltrim((string) parse_url($data['url'], PHP_URL_PATH), '/\\');
            $query = parse_url($data['url'], PHP_URL_QUERY);

            return $query ? $path.'?'.$query : $path;
        }

        if ($user->isLandlord() && ! empty($data['tenant_id'])) {
            return route('landlord.tenants.show', $data['tenant_id']);
        }

        if ($user->isTenant() && ($data['type'] ?? null) === 'rent_overdue') {
            return route('tenant.payments');
        }

        return route('notifications.index');
    }
}
