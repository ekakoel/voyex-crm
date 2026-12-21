<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignedInquiryDeadlineReminder extends Notification
{
    use Queueable;

    public function __construct(private readonly Inquiry $inquiry)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->inquiry->loadMissing(['customer:id,name']);
        $timezone = (string) config('app.schedule_timezone', config('app.timezone'));
        $deadlineLabel = $this->inquiry->deadline?->toDateString() <= now($timezone)->toDateString()
            ? 'today'
            : 'tomorrow';

        return (new MailMessage)
            ->subject('Reminder: Inquiry deadline is '.$deadlineLabel)
            ->markdown('emails.inquiries.assigned-deadline-reminder', [
                'userName' => (string) ($notifiable->name ?? ''),
                'inquiryNumber' => (string) ($this->inquiry->inquiry_number ?? '-'),
                'customerName' => (string) ($this->inquiry->customer?->name ?? '-'),
                'deadline' => $this->inquiry->deadline?->format('Y-m-d') ?? '-',
                'status' => (string) ($this->inquiry->status ?? '-'),
                'priority' => (string) ($this->inquiry->priority ?? '-'),
                'deadlineLabel' => $deadlineLabel,
                'inquiryUrl' => route('inquiries.show', $this->inquiry),
            ]);
    }
}
