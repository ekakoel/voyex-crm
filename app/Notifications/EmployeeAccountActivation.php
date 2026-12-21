<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmployeeAccountActivation extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(ui_phrase('Activate your employee account'))
            ->greeting('Hello '.$notifiable->name.',')
            ->line(ui_phrase('An employee account has been created for you. Set your password to activate and access your account.'))
            ->action(ui_phrase('Create Password'), route('password.reset', [
                'token' => $this->token,
                'email' => $notifiable->email,
            ]))
            ->line(ui_phrase('This secure link expires in 60 minutes and can only be used once.'));
    }
}
