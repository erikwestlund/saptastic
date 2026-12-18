<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SignInCode extends Notification
{
    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Saptastic sign-in code')
            ->greeting('Sign in to Saptastic')
            ->line('Enter this code in the browser where you requested it.')
            ->line("**{$this->code}**")
            ->line('The code expires in 10 minutes. If you didn’t request it, you can ignore this email.');
    }
}
