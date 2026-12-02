<?php

namespace App\Console\Commands;

use App\Models\Attestation;
use App\Models\NotificationLog;
use App\Models\NotificationPreference;
use App\Models\Provider;
use App\Models\Setting;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Console\Command;

class RefreshAttestations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attestations:refresh';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate attestation statuses and send due/overdue reminders.';

    public function handle(): int
    {
        $reminderDays = collect(Setting::get('attestation.reminder_days', [30, 14, 7]))
            ->map(fn (mixed $days): int => (int) $days)
            ->sort()
            ->values()
            ->all();

        $statusUpdates = $this->refreshStatuses();
        $remindersSent = $this->sendReminders($reminderDays);

        $this->info("Updated {$statusUpdates} attestation status(es) and sent {$remindersSent} reminder(s).");

        return self::SUCCESS;
    }

    private function refreshStatuses(): int
    {
        $updated = 0;

        Attestation::query()->chunkById(200, function ($attestations) use (&$updated): void {
            foreach ($attestations as $attestation) {
                $status = $attestation->resolveStatus();

                if ($attestation->status === $status) {
                    continue;
                }

                $attestation->forceFill(['status' => $status])->saveQuietly();
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * @param  list<int>  $reminderDays
     */
    private function sendReminders(array $reminderDays): int
    {
        $sent = 0;

        Provider::query()
            ->with(['latestAttestation', 'assignedUser'])
            ->whereHas('latestAttestation')
            ->whereHas('assignedUser', fn ($query) => $query->where('is_active', true))
            ->chunkById(100, function ($providers) use ($reminderDays, &$sent): void {
                foreach ($providers as $provider) {
                    if ($this->sendReminder($provider, $reminderDays)) {
                        $sent++;
                    }
                }
            });

        return $sent;
    }

    /**
     * @param  list<int>  $reminderDays
     */
    private function sendReminder(Provider $provider, array $reminderDays): bool
    {
        $attestation = $provider->latestAttestation;
        $user = $provider->assignedUser;

        if ((! $attestation) || (! $user)) {
            return false;
        }

        $reminderKey = $this->reminderKey($attestation, $reminderDays);

        if ($reminderKey === null) {
            return false;
        }

        $preference = NotificationPreference::query()
            ->where('user_id', $user->id)
            ->where('event', 'attestation.due')
            ->first();

        if ($preference && (! $preference->in_app)) {
            return false;
        }

        $alreadySent = NotificationLog::query()
            ->where('user_id', $user->id)
            ->where('event', 'attestation.due')
            ->where('related_type', Attestation::class)
            ->where('related_id', $attestation->id)
            ->where('reminder_key', $reminderKey)
            ->exists();

        if ($alreadySent) {
            return false;
        }

        $isOverdue = $attestation->due_at->isPast();

        $notification = Notification::make()
            ->title($isOverdue ? 'Attestation overdue' : 'Attestation due soon')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->body($isOverdue
                ? "{$provider->full_name}'s attestation was due {$attestation->due_at->format('M d, Y')}."
                : "{$provider->full_name}'s attestation is due {$attestation->due_at->format('M d, Y')}.");

        $isOverdue
            ? $notification->danger()
            : $notification->warning();

        $notification->sendToDatabase($user);

        NotificationLog::create([
            'user_id' => $user->id,
            'event' => 'attestation.due',
            'related_type' => Attestation::class,
            'related_id' => $attestation->id,
            'reminder_key' => $reminderKey,
            'sent_at' => now(),
        ]);

        return true;
    }

    /**
     * Pick the closest reminder window for the attestation, or "overdue".
     *
     * @param  list<int>  $reminderDays
     */
    private function reminderKey(Attestation $attestation, array $reminderDays): ?string
    {
        if (blank($attestation->due_at)) {
            return null;
        }

        $minutesUntilDue = today()->diffInMinutes($attestation->due_at->copy()->startOfDay(), false);

        if ($minutesUntilDue < 0) {
            return "overdue@{$attestation->due_at->toDateString()}";
        }

        $daysUntilDue = (int) today()->diffInDays($attestation->due_at->copy()->startOfDay());

        foreach ($reminderDays as $threshold) {
            if ($daysUntilDue <= $threshold) {
                return "{$threshold}@{$attestation->due_at->toDateString()}";
            }
        }

        return null;
    }
}
