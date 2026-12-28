<?php

namespace Tests\Feature;

use App\Models\MpesaPayment;
use App\Models\PaymentSubmission;
use App\Models\RentNotice;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\ArrearsEscalationNotification;
use App\Notifications\PaymentWaitingNotification;
use App\Notifications\RentOverdueNotification;
use App\Services\RentAllocationService;
use App\Services\RentReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Concerns\CreatesRentScenario;
use Tests\TestCase;

class RentReminderTest extends TestCase
{
    use CreatesRentScenario;
    use RefreshDatabase;

    private function reminders(): RentReminderService
    {
        return app(RentReminderService::class);
    }

    public function test_stage_one_reminder_is_issued_and_notifies_both_parties(): void
    {
        Notification::fake();

        $landlord = $this->landlord();
        $property = $this->property($landlord);
        $unit = $this->unit($property, 10000);
        $user = $this->tenantUser();
        $tenant = $this->tenant($property, $unit, $user);

        $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->subDays(2)->toDateString());

        $stats = $this->reminders()->run();

        $this->assertSame(1, $stats['reminders']);
        $this->assertDatabaseHas('rent_notices', [
            'tenant_id' => $tenant->id,
            'type' => 'payment_reminder',
            'stage' => 1,
        ]);

        Notification::assertSentTo($user, RentOverdueNotification::class);
        Notification::assertSentTo($landlord, ArrearsEscalationNotification::class);
    }

    public function test_duplicate_reminders_within_cooldown_are_skipped(): void
    {
        Notification::fake();

        $landlord = $this->landlord();
        $property = $this->property($landlord);
        $unit = $this->unit($property, 10000);
        $tenant = $this->tenant($property, $unit, $this->tenantUser());
        $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->subDays(2)->toDateString());

        $this->reminders()->run();
        $second = $this->reminders()->run();

        $this->assertSame(1, $second['skipped']);
        $this->assertSame(
            1,
            RentNotice::where('tenant_id', $tenant->id)->where('type', 'payment_reminder')->count()
        );
    }

    public function test_escalation_stage_is_reached_for_long_overdue_accounts(): void
    {
        Notification::fake();

        $landlord = $this->landlord();
        $property = $this->property($landlord);
        $unit = $this->unit($property, 10000);
        $tenant = $this->tenant($property, $unit, $this->tenantUser());
        $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->subDays(25)->toDateString());

        $stats = $this->reminders()->run();

        $this->assertSame(1, $stats['escalations']);
        $this->assertDatabaseHas('rent_notices', [
            'tenant_id' => $tenant->id,
            'type' => 'escalation',
            'stage' => 3,
        ]);
    }

    public function test_notification_preferences_can_suppress_channels(): void
    {
        Notification::fake();
        config()->set('rent.notify_tenant', false);

        $landlord = $this->landlord();
        $property = $this->property($landlord);
        $unit = $this->unit($property, 10000);
        $user = $this->tenantUser();
        $tenant = $this->tenant($property, $unit, $user);
        $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->subDays(2)->toDateString());

        $this->reminders()->run();

        Notification::assertNotSentTo($user, RentOverdueNotification::class);
        Notification::assertSentTo($landlord, ArrearsEscalationNotification::class);
    }

    private function overdueTenant(User $landlord, float $rent = 10000): array
    {
        $property = $this->property($landlord);
        $unit = $this->unit($property, $rent);
        $user = $this->tenantUser();
        $tenant = $this->tenant($property, $unit, $user);

        return [$tenant, $user, $this->rent($tenant, $property, $unit, now()->month, now()->year, $rent, now()->subDays(5)->toDateString())];
    }

    private function submission(Tenant $tenant, RentRecord $rent, float $amount): PaymentSubmission
    {
        return PaymentSubmission::create([
            'tenant_id' => $tenant->id, 'rent_record_id' => $rent->id, 'method' => 'mpesa', 'paid_to' => 'Till 123456', 'amount' => $amount,
            'reference' => 'ABC1234567', 'active_reference' => 'ABC1234567', 'payment_date' => now()->toDateString(), 'status' => 'pending',
        ]);
    }

    public function test_a_waiting_payment_that_covers_the_arrears_holds_the_reminder(): void
    {
        $landlord = $this->landlord();
        [$tenant, $user, $rent] = $this->overdueTenant($landlord);
        $submission = $this->submission($tenant, $rent, 10000);

        $this->assertSame(['reminders' => 0, 'escalations' => 0, 'skipped' => 0, 'held' => 1], $this->reminders()->run());
        $this->assertSame(0, RentNotice::count());
        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(0, $landlord->notifications()->count());

        $submission->update(['status' => 'rejected', 'active_reference' => null]);

        $this->assertSame(1, $this->reminders()->run()['reminders']);
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_the_landlord_is_asked_to_confirm_a_payment_left_waiting(): void
    {
        $landlord = $this->landlord();
        [$tenant, $user, $rent] = $this->overdueTenant($landlord);
        $this->submission($tenant, $rent, 10000);

        $this->travel(1)->days();
        $this->reminders()->run();
        $this->reminders()->run();
        $this->travel(1)->days();
        $this->reminders()->run();

        $notification = $landlord->notifications()->sole();
        $this->assertSame(PaymentWaitingNotification::class, $notification->type);
        $this->assertSame(route('landlord.payment-submissions.index'), $notification->data['url']);

        $this->travel(4)->days();
        $this->reminders()->run();
        $this->assertSame(2, $landlord->notifications()->count());
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_a_part_payment_is_mentioned_in_the_reminder(): void
    {
        Notification::fake();
        [$tenant, $user, $rent] = $this->overdueTenant($this->landlord());
        $this->submission($tenant, $rent, 4000);

        $this->assertSame(1, $this->reminders()->run()['reminders']);

        Notification::assertSentTo($user, RentOverdueNotification::class, fn ($notification) => str_contains(
            implode(' ', $notification->toMail($user)->introLines), 'KES 4,000.00 you sent is waiting for your landlord'
        ));
    }

    public function test_only_mpesa_prompts_with_a_receipt_hold_the_reminder(): void
    {
        [$tenant, , $rent] = $this->overdueTenant($this->landlord());
        $prompt = MpesaPayment::create([
            'tenant_id' => $tenant->id, 'rent_record_id' => $rent->id, 'phone_number' => '254712345678', 'amount' => 10000,
            'checkout_request_id' => 'ws_1', 'merchant_request_id' => 'm_1', 'status' => 'pending', 'mpesa_receipt_number' => 'ABC1234567',
        ]);

        $this->assertSame(1, $this->reminders()->run()['held']);

        $prompt->update(['mpesa_receipt_number' => null]);
        $this->assertSame(1, $this->reminders()->run()['reminders']);
    }

    public function test_payment_does_not_erase_a_formal_notice_already_issued(): void
    {
        $landlord = $this->landlord();
        $property = $this->property($landlord);
        $unit = $this->unit($property, 10000);
        $tenant = $this->tenant($property, $unit, $this->tenantUser());
        $rent = $this->rent($tenant, $property, $unit, now()->month, now()->year, 10000, now()->subDays(20)->toDateString());

        $notice = RentNotice::create([
            'tenant_id' => $tenant->id,
            'rent_record_id' => $rent->id,
            'type' => 'formal_notice',
            'stage' => 1,
            'issued_at' => now()->subDays(2)->toDateString(),
            'recipient' => 'tenant@example.com',
            'delivery_status' => 'sent',
        ]);

        app(RentAllocationService::class)->recordPayment($tenant, 2000, ['payment_date' => now()->toDateString()]);

        $this->assertDatabaseHas('rent_notices', [
            'id' => $notice->id,
            'delivery_status' => 'sent',
        ]);
    }
}
