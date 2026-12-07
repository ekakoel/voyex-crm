<?php

namespace App\Notifications;

use App\Models\Itinerary;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ItineraryAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Itinerary $itinerary,
        private readonly string $action = 'assigned'
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->itinerary->loadMissing(['inquiry.customer:id,name']);

        $actionLabels = [
            'assigned' => 'assigned to you',
            'reassigned' => 'reassigned to you',
        ];

        $actionLabel = $actionLabels[$this->action] ?? 'assigned to you';

        return (new MailMessage)
            ->subject("Itinerary {$actionLabel}: {$this->itinerary->title}")
            ->markdown('emails.itineraries.assigned', [
                'userName' => (string) ($notifiable->name ?? ''),
                'itineraryTitle' => (string) ($this->itinerary->title ?? '-'),
                'itineraryDuration' => (int) ($this->itinerary->duration_days ?? 0).'D'.((int) ($this->itinerary->duration_nights ?? 0) > 0 ? '/'.(int) $this->itinerary->duration_nights.'N' : ''),
                'destination' => (string) ($this->itinerary->destination ?? '-'),
                'status' => (string) ($this->itinerary->status ?? '-'),
                'actionLabel' => ucfirst($this->action),
                'itineraryUrl' => route('itineraries.show', $this->itinerary),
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
            'type' => 'itinerary_assigned',
            'title' => "Itinerary {$actionLabel}",
            'message' => "Itinerary {$this->itinerary->title} has been {$actionLabel}",
            'itinerary_id' => (int) $this->itinerary->id,
            'itinerary_title' => (string) ($this->itinerary->title ?? ''),
            'itinerary_duration' => (int) ($this->itinerary->duration_days ?? 0).'D'.((int) ($this->itinerary->duration_nights ?? 0) > 0 ? '/'.(int) $this->itinerary->duration_nights.'N' : ''),
            'destination' => (string) ($this->itinerary->destination ?? ''),
            'status' => (string) ($this->itinerary->status ?? ''),
            'action' => $this->action,
            'url' => route('itineraries.show', $this->itinerary),
            'icon' => 'route',
            'color' => 'green',
        ];
    }
}
