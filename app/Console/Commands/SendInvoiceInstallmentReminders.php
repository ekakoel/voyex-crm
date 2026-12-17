<?php

namespace App\Console\Commands;

use App\Models\InvoiceInstallment;
use App\Notifications\InvoiceInstallmentReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendInvoiceInstallmentReminders extends Command
{
    protected $signature = 'billing:send-installment-reminders {--date=}'
        .' {--dry-run : List reminders without sending email or changing records}';

    protected $description = 'Email agents about due or overdue invoice installments';

    public function handle(): int
    {
        $date = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))->toDateString()
            : today()->toDateString();
        $installments = InvoiceInstallment::query()
            ->where('status', '!=', 'paid')
            ->whereDate('due_date', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('last_reminded_at')->orWhereDate('last_reminded_at', '<', $date);
            })
            ->with(['invoice.generatedBy', 'invoice.booking.quotation.inquiry.handledBy'])
            ->get();

        $sent = 0;
        foreach ($installments as $installment) {
            $users = collect([
                $installment->invoice?->generatedBy,
                $installment->invoice?->booking?->quotation?->inquiry?->handledBy,
            ])->filter(fn ($user) => $user && filled($user->email))->unique('id')->values();

            if ($this->option('dry-run')) {
                $this->line(($installment->invoice?->invoice_number ?? '-').' installment '.$installment->installment_number.' recipients='.$users->count());
                continue;
            }

            foreach ($users as $user) {
                $user->notify(new InvoiceInstallmentReminder($installment));
                $sent++;
            }
            if ($users->isNotEmpty()) {
                $installment->forceFill(['last_reminded_at' => now()])->saveQuietly();
            }
        }

        $this->info($this->option('dry-run') ? 'Reminders previewed: '.$installments->count() : "Reminder emails sent: {$sent}");

        return self::SUCCESS;
    }
}
