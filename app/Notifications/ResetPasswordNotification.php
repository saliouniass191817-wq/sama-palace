<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);

        return (new MailMessage)
            ->subject(__('messages.auth.reset_email_subject'))
            ->greeting(__('messages.auth.reset_email_greeting'))
            ->line(__('messages.auth.reset_email_instruction'))
            ->action(__('messages.auth.reset_email_action'), $url)
            ->line(__('messages.auth.reset_email_expiration'))
            ->line(__('messages.auth.reset_email_ignore'));
    }
}
