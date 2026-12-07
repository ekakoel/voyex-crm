<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InquiryAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Inquiry $inquiry,
        private readonly string $action = 'assigned'
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->inquiry->loadMissing(['customer:id,name']);

        $actionLabels = [
            'assigned' => 'assigned to you',
            'reassigned' => 'reassigned to you',
        ];

        $actionLabel = $actionLabels[$this->action] ?? 'assigned to you';

        return (new MailMessage)
            ->subject("Inquiry {$actionLabel}: {$this->inquiry->inquiry_number}")
            ->markdown('emails.inquiries.assigned', [
                'userName' => (string) ($notifiable->name ?? ''),
                'inquiryNumber' => (string) ($this->inquiry->inquiry_number ?? '-'),
                'customerName' => (string) ($this->inquiry->customer?->name ?? '-'),
                'deadline' => $this->inquiry->deadline?->format('Y-m-d') ?? '-',
                'status' => (string) ($this->inquiry->status ?? '-'),
                'priority' => (string) ($this->inquiry->priority ?? '-'),
                'actionLabel' => ucfirst($this->action),
                'inquiryUrl' => route('inquiries.show', $this->inquiry),
            ]);
    }

    public function toArray($notifiable): array
    {
        $actionLabels = [
            'assigned' => 'assigned to you',
            'reassigned' => 'reassigned to you',
        ];

        $actionLabel = $actionLabels[$this->action] ?? 'assigned to you';

        return [
            'type' => 'inquiry_assigned',
            'title' => "Inquiry {$actionLabel}",
            'message' => "Inquiry {$this->inquiry->inquiry_number} has been {$actionLabel}",
            'inquiry_id' => (int) $this->inquiry->id,
            'inquiry_number' => (string) ($this->inquiry->inquiry_number ?? ''),
            'customer_name' => (string) ($this->inquiry->customer?->name ?? ''),
            'deadline' => $this->inquiry->deadline?->format('Y-m-d'),
            'status' => (string) ($this->inquiry->status ?? ''),
            'priority' => (string) ($this->inquiry->priority ?? ''),
            'action' => $this->action,
            'url' => route('inquiries.show', $this->inquiry),
            'icon' => 'file-lines',
            'color' => 'blue',
        ];
    }
}
