<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'tenant'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function notify(User $user, array $data): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => $data,
        ]);
    }

    public function test_opening_a_notification_marks_it_read_and_goes_to_its_page(): void
    {
        $user = $this->user();
        $notification = $this->notify($user, [
            'message' => 'Refund recorded',
            'url' => 'http://old-host.test/tenant/deposit?tab=refund',
        ]);

        $this->actingAs($user)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(url('/tenant/deposit?tab=refund'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_never_redirects_to_another_site(): void
    {
        $user = $this->user();
        $notification = $this->notify($user, ['message' => 'Odd', 'url' => 'https://evil.test//evil.test/x']);

        $this->actingAs($user)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(url('/evil.test/x'));
    }

    public function test_notifications_without_a_link_go_to_a_useful_page(): void
    {
        $tenant = $this->user();
        $overdue = $this->notify($tenant, ['type' => 'rent_overdue', 'tenant_id' => 1, 'message' => 'Rent overdue']);
        $landlord = $this->user('landlord');
        $arrears = $this->notify($landlord, ['type' => 'arrears_escalation', 'tenant_id' => 7, 'message' => 'Arrears']);

        $this->actingAs($tenant)
            ->post(route('notifications.open', $overdue->id))
            ->assertRedirect(route('tenant.payments'));
        $this->actingAs($landlord)
            ->post(route('notifications.open', $arrears->id))
            ->assertRedirect(route('landlord.tenants.show', 7));
    }

    public function test_a_user_cannot_open_someone_elses_notification(): void
    {
        $notification = $this->notify($this->user(), ['message' => 'Private']);

        $this->actingAs($this->user())
            ->post(route('notifications.open', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_only_touches_own_notifications(): void
    {
        $user = $this->user();
        $mine = $this->notify($user, ['message' => 'Mine']);
        $theirs = $this->notify($this->user(), ['message' => 'Theirs']);

        $this->actingAs($user)->post(route('notifications.read-all'))->assertRedirect();

        $this->assertNotNull($mine->fresh()->read_at);
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_the_list_shows_own_notifications_and_requires_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $user = $this->user();
        $this->notify($user, ['message' => 'Your deposit was received']);
        $this->notify($this->user(), ['message' => 'Someone else']);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Your deposit was received')
            ->assertDontSee('Someone else');
    }
}
