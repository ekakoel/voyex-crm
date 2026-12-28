<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Inquiry;
use App\Models\User;
use App\Notifications\AssignedInquiryDeadlineReminder;
use App\Notifications\UnassignedInquiryDeadlineDigest;
use App\Support\InquiryDeadlineReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendReservationDraftDeadlineReminder extends Command
{
    protected $signature = 'inquiries:notify-reservation-draft-deadline-tomorrow {--date=}';

    protected $description = 'Remind inquiry handlers and Reservation employees about unassigned inquiries due today or tomorrow';

    public function handle(): int
    {
        $timezone = (string) config('app.schedule_timezone', config('app.timezone'));
        $baseDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'), $timezone)->startOfDay()
            : now($timezone)->startOfDay();
        $today = $baseDate->toDateString();
        $tomorrow = $baseDate->copy()->addDay()->toDateString();

        $inquiries = InquiryDeadlineReminder::pendingQuotationQuery()
            ->where('reminder_enabled', true)
            ->whereDate('deadline', '>=', $today)
            ->whereDate('deadline', '<=', $tomorrow)
            ->with(['customer:id,name'])
            ->get(['id', 'inquiry_number', 'customer_id', 'status', 'priority', 'deadline', 'handled_by', 'assigned_to']);

        if ($inquiries->isEmpty()) {
            $this->info("No active inquiries found with a deadline on {$today} or {$tomorrow}.");

            return Command::SUCCESS;
        }

        $assigned = 0;
        $unassignedRecipients = 0;
        $unassigned = collect();

        foreach ($inquiries as $inquiry) {
            $handlerId = (int) ($inquiry->handled_by ?? 0) ?: (int) ($inquiry->assigned_to ?? 0);
            if ($handlerId <= 0) {
                $unassigned->push($inquiry);

                continue;
            }

            $user = User::query()
                ->whereKey($handlerId)
                ->whereNotNull('email')
                ->where('email', '<>', '')
                ->first(['id', 'name', 'email']);
            if (! $user || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $log = $this->logRow($inquiry, $user, 'assigned_deadline_today_or_tomorrow', $today);
            if ((int) DB::table('inquiry_notification_logs')->insertOrIgnore($log) !== 1) {
                continue;
            }

            try {
                $user->notify(new AssignedInquiryDeadlineReminder($inquiry));
            } catch (Throwable $exception) {
                $this->removeLog($log);
                report($exception);
                $this->error("Failed to send inquiry {$inquiry->inquiry_number} reminder to user {$user->id}.");

                continue;
            }

            $this->recordReminderActivity($inquiry, $user, $timezone);
            $assigned++;
        }

        $reservationUsers = User::role(['Reservation'])
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->get(['id', 'name', 'email']);

        foreach ($reservationUsers as $user) {
            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $reserved = collect();
            foreach ($unassigned as $inquiry) {
                $log = $this->logRow($inquiry, $user, 'unassigned_deadline_today_or_tomorrow', $today);
                if ((int) DB::table('inquiry_notification_logs')->insertOrIgnore($log) === 1) {
                    $reserved->push(['inquiry' => $inquiry, 'log' => $log]);
                }
            }

            if ($reserved->isEmpty()) {
                continue;
            }

            try {
                $user->notify(new UnassignedInquiryDeadlineDigest(
                    $reserved->pluck('inquiry')->values()
                ));
            } catch (Throwable $exception) {
                $reserved->each(fn (array $item) => $this->removeLog($item['log']));
                report($exception);
                $this->error("Failed to send unassigned inquiry digest to user {$user->id}.");

                continue;
            }

            foreach ($reserved as $item) {
                $this->recordReminderActivity($item['inquiry'], $user, $timezone);
            }
            $unassignedRecipients++;
        }

        $this->info("Assigned inquiry reminders sent: {$assigned}; unassigned digests sent: {$unassignedRecipients}.");

        return Command::SUCCESS;
    }

    private function logRow(Inquiry $inquiry, User $user, string $type, string $notifyDate): array
    {
        return [
            'inquiry_id' => (int) $inquiry->id,
            'user_id' => (int) $user->id,
            'type' => $type,
            'notify_date' => $notifyDate,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function removeLog(array $log): void
    {
        DB::table('inquiry_notification_logs')
            ->where('inquiry_id', $log['inquiry_id'])
            ->where('user_id', $log['user_id'])
            ->where('type', $log['type'])
            ->where('notify_date', $log['notify_date'])
            ->delete();
    }

    private function recordReminderActivity(Inquiry $inquiry, User $user, string $timezone): void
    {
        $sentAt = now($timezone);
        ActivityLog::query()->create([
            'user_id' => null,
            'module' => 'Inquiry',
            'action' => 'reminder_email_sent',
            'subject_id' => (int) $inquiry->id,
            'subject_type' => $inquiry->getMorphClass(),
            'properties' => [
                'note' => sprintf(
                    'Inquiry deadline reminder email sent to %s at %s.',
                    (string) ($user->name ?? '-'),
                    $sentAt->format('Y-m-d (H:i)')
                ),
                'recipient_name' => (string) ($user->name ?? ''),
                'recipient_email' => (string) ($user->email ?? ''),
                'sent_at' => $sentAt->toDateTimeString(),
            ],
        ]);
    }
}
