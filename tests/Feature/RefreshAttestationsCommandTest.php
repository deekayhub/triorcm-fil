<?php

namespace Tests\Feature;

use App\Enums\AttestationStatus;
use App\Models\Attestation;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefreshAttestationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_recalculates_stored_statuses_from_the_due_date(): void
    {
        $attestation = Attestation::factory()->create([
            'due_at' => today()->subDays(2),
        ]);

        // Simulate a status that has gone stale since the record was saved.
        Attestation::query()
            ->whereKey($attestation->id)
            ->update(['status' => AttestationStatus::Current->value]);

        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertSame(AttestationStatus::Overdue, $attestation->refresh()->status);
    }

    public function test_it_sends_a_due_soon_reminder_once_to_the_assigned_user(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $provider = Provider::factory()->create([
            'assigned_user_id' => $user->id,
        ]);

        $attestation = Attestation::factory()->for($provider)->create([
            'due_at' => today()->addDays(6),
        ]);

        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'event' => 'attestation.due',
            'related_type' => Attestation::class,
            'related_id' => $attestation->id,
            'reminder_key' => '7@'.$attestation->due_at->toDateString(),
        ]);

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('Attestation due soon', $user->notifications()->first()->data['title']);

        // The reminder log prevents the same window from alerting twice.
        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertSame(1, NotificationLog::count());
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_it_sends_an_overdue_reminder(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $provider = Provider::factory()->create([
            'assigned_user_id' => $user->id,
        ]);

        $attestation = Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDays(4),
        ]);

        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $user->id,
            'related_id' => $attestation->id,
            'reminder_key' => 'overdue@'.$attestation->due_at->toDateString(),
        ]);

        $this->assertSame('Attestation overdue', $user->notifications()->first()->data['title']);
    }

    public function test_it_respects_a_disabled_in_app_notification_preference(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        NotificationPreference::create([
            'user_id' => $user->id,
            'event' => 'attestation.due',
            'in_app' => false,
            'email' => false,
        ]);

        $provider = Provider::factory()->create([
            'assigned_user_id' => $user->id,
        ]);

        Attestation::factory()->for($provider)->create([
            'due_at' => today()->addDays(5),
        ]);

        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertSame(0, NotificationLog::count());
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_it_skips_providers_without_an_assigned_user(): void
    {
        $provider = Provider::factory()->create([
            'assigned_user_id' => null,
        ]);

        Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDays(4),
        ]);

        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertSame(0, NotificationLog::count());
    }

    public function test_it_only_reminds_from_the_latest_attestation_for_a_provider(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $provider = Provider::factory()->create([
            'assigned_user_id' => $user->id,
        ]);

        Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDays(30),
        ]);

        $latest = Attestation::factory()->for($provider)->create([
            'due_at' => today()->addDays(6),
        ]);

        $this->artisan('attestations:refresh')->assertSuccessful();

        $this->assertSame(1, NotificationLog::count());
        $this->assertSame($latest->id, NotificationLog::query()->sole()->related_id);
    }
}
