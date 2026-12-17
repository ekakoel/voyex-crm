<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingReviewReminder extends Notification
{
    use Queueable;

    public function __construct(private readonly Booking $booking) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title' => 'Booking review required',
            'message' => 'Travel period has ended. Review services, invoice and payments before closing this booking.',
            'url' => route('bookings.show', $this->booking),
            'booking_id' => (int) $this->booking->id,
            'booking_number' => (string) $this->booking->booking_number,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Booking review required: '.$this->booking->booking_number)
            ->line('The travel period has ended. Please review the services, final invoice and payments before closing this booking.')
            ->action('Review booking', route('bookings.show', $this->booking));
    }
}
