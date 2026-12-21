<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class UnassignedInquiryDeadlineDigest extends Notification
{
    use Queueable;

    public function __construct(private readonly Collection $inquiries)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $timezone = (string) config('app.schedule_timezone', config('app.timezone'));
        $today = now($timezone)->toDateString();
        $items = $this->inquiries->sortBy(fn ($inquiry) => $inquiry->deadline?->toDateString())
            ->map(function ($inquiry) use ($today): array {
            $inquiry->loadMissing(['customer:id,name']);

            return [
                'number' => (string) ($inquiry->inquiry_number ?? '-'),
                'customer' => (string) ($inquiry->customer?->name ?? '-'),
                'deadline' => $inquiry->deadline?->format('Y-m-d') ?? '-',
                'deadline_label' => $inquiry->deadline?->toDateString() === $today ? 'Today' : 'Tomorrow',
                'priority' => ucfirst((string) ($inquiry->priority ?? '-')),
                'url' => route('inquiries.show', $inquiry),
            ];
            })->all();

        return (new MailMessage)
            ->subject('Unassigned inquiries need attention today')
            ->markdown('emails.inquiries.unassigned-deadline-digest', [
                'userName' => (string) ($notifiable->name ?? ''),
                'items' => $items,
            ]);
    }
}
