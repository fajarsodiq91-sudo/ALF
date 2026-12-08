<?php

namespace Tests\Feature;

use App\Models\EmailLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmailLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_sent_emails_are_recorded_and_shown_in_the_email_log(): void
    {
        Mail::html('<p>Hello there</p>', fn ($message) => $message->to('someone@example.com')->subject('Test subject'));

        $log = EmailLog::sole();
        $this->assertSame('Test subject', $log->subject);
        $this->assertSame('someone@example.com', $log->recipients);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->get(route('settings.email-logs.index'))->assertOk()->assertSee('Test subject');
        $this->actingAs($admin)->get(route('settings.email-logs.show', $log))->assertOk()->assertSee('someone@example.com');
        $this->actingAs($admin)->get(route('settings.email-logs.body', $log))->assertOk()->assertSee('Hello there');
    }

    public function test_users_without_the_system_permission_cannot_see_the_email_log(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('Viewer');

        $this->actingAs($viewer)->get(route('settings.email-logs.index'))->assertForbidden();
    }
}
