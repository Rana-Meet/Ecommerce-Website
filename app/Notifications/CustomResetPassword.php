<?php
namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class CustomResetPassword extends ResetPassword
{
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject("Reset Your Password | Meet's Shop")
            ->greeting("Hello " . ($notifiable->name ?? 'Customer') . "!")
            ->line("We received a password reset request for your Meet's Shop account.")
            ->line("Click the button below to reset your password.")
            ->action("RESET PASSWORD", $this->resetUrl($notifiable))
            ->line("If you did not request a password reset, you can ignore this email.")
            ->salutation("Meet's Shop Customer Support");
    }
}