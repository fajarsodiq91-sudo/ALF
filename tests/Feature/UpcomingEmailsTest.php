<?php

namespace Tests\Feature;

use App\Mail\CustomScheduledMail;
use App\Mail\TrainingUpdateMail;
use App\Models\Customer;
use App\Models\ScheduledEmailOverride;
use App\Models\TrainingSession;
use App\Models\TrainingSessionMeeting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Settings → Upcoming Emails lists the scheduled emails, and a manual change there is honoured when they go out. */
class UpcomingEmailsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private TrainingSessionMeeting $meeting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Carbon::setTestNow('2026-09-15 07:30:00');
        Mail::fake();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');

        $customer = Customer::factory()->create(['email' => 'hrd@pt.test']);
        $session = TrainingSession::factory()->create(['customer_id' => $customer->id, 'status' => 'planned']);
        $this->meeting = TrainingSessionMeeting::factory()->create([
            'training_session_id' => $session->id, 'meeting_date' => '2026-09-17', 'start_time' => '09:00', 'end_time' => '12:00',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dayBeforeKey(): string
    {
        return "meeting:{$this->meeting->id}:2026-09-17:day-before:customer:{$this->meeting->session->customer_id}";
    }

    public function test_the_list_shows_who_gets_what_and_when(): void
    {
        $this->actingAs($this->admin)->get(route('settings.upcoming-emails.index'))
            ->assertOk()
            ->assertSee('Meeting reminder (day before)')
            ->assertSee('Wed, 16 Sep 2026 08:00')
            ->assertSee('Meeting reminder (1 hour before)')
            ->assertSee('Thu, 17 Sep 2026 08:00')
            ->assertSee('hrd@pt.test');

        $this->actingAs($this->admin)->get(route('settings.upcoming-emails.edit', ['key' => $this->dayBeforeKey()]))
            ->assertOk()->assertSee('Reminder: your meeting is tomorrow');
        $this->actingAs($this->admin)->get(route('settings.upcoming-emails.preview', ['key' => $this->dayBeforeKey()]))
            ->assertOk()->assertSee('Reminder: your meeting is tomorrow');
    }

    public function test_changed_recipients_and_text_are_used_when_it_goes_out(): void
    {
        $this->actingAs($this->admin)->put(route('settings.upcoming-emails.update', ['key' => $this->dayBeforeKey()]), [
            'skip' => '0', 'recipients' => 'boss@pt.test, it@pt.test', 'subject' => 'See you tomorrow', 'body' => 'Please bring a laptop.',
        ])->assertRedirect(route('settings.upcoming-emails.index'));

        Carbon::setTestNow('2026-09-16 08:00:00');
        $this->artisan('meetings:send-reminders day-before');

        Mail::assertNotSent(TrainingUpdateMail::class);
        Mail::assertSent(CustomScheduledMail::class, 2);
        Mail::assertSent(CustomScheduledMail::class, fn ($mail) => $mail->hasTo('boss@pt.test') && $mail->mailSubject === 'See you tomorrow' && $mail->body === 'Please bring a laptop.');
    }

    public function test_a_skipped_email_is_not_sent(): void
    {
        $default = $this->actingAs($this->admin)->get(route('settings.upcoming-emails.edit', ['key' => $this->dayBeforeKey()]))->viewData('default');

        $this->actingAs($this->admin)->put(route('settings.upcoming-emails.update', ['key' => $this->dayBeforeKey()]), [
            'skip' => '1', 'recipients' => 'hrd@pt.test', ...$default,
        ]);

        Carbon::setTestNow('2026-09-16 08:00:00');
        $this->artisan('meetings:send-reminders day-before');

        Mail::assertNothingSent();
    }

    public function test_sending_now_stops_the_scheduled_copy(): void
    {
        $this->actingAs($this->admin)->post(route('settings.upcoming-emails.send', ['key' => $this->dayBeforeKey()]))
            ->assertRedirect(route('settings.upcoming-emails.index'));

        Mail::assertSent(TrainingUpdateMail::class, 1);
        $this->assertNotNull(ScheduledEmailOverride::firstWhere('key', $this->dayBeforeKey())->sent_at);

        Carbon::setTestNow('2026-09-16 08:00:00');
        $this->artisan('meetings:send-reminders day-before');

        Mail::assertSent(TrainingUpdateMail::class, 1);
    }

    public function test_users_without_the_system_permission_cannot_open_it(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('Viewer');

        $this->actingAs($viewer)->get(route('settings.upcoming-emails.index'))->assertForbidden();
    }
}
